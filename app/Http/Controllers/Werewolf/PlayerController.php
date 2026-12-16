<?php

namespace App\Http\Controllers\Werewolf;

use App\Http\Controllers\Controller;
use App\Models\Werewolf\GameAction;
use App\Models\Werewolf\GameVote;
use App\Models\Werewolf\Room;
use App\Models\Werewolf\RoomPlayer;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class PlayerController extends Controller
{
    // Developer simulation identity is session-scoped and only available locally.
    // Normal players continue to authenticate exclusively through the ww_player cookie.
    private function me(Request $r): ?RoomPlayer
    {
        if (app()->environment('local') && Auth::check()) {
            $testPlayerId = $r->session()->get('ww_test_player_id');

            if ($testPlayerId) {
                $testPlayer = RoomPlayer::with('room.timer')
                    ->whereKey($testPlayerId)
                    ->whereHas('room', function ($query) {
                        $query->where('admin_id', Auth::id())
                            ->where('is_test', true);
                    })
                    ->first();

                if ($testPlayer) {
                    return $testPlayer;
                }

                $r->session()->forget('ww_test_player_id');
            }
        }

        $token = $r->cookie('ww_player');
        return $token
            ? RoomPlayer::with('room.timer')
                ->where('access_token_hash', hash('sha256', $token))
                ->first()
            : null;
    }

    private function findRoom(string $code): Room
    {
        return Room::where('code', strtoupper($code))->orWhere('share_token', $code)->firstOrFail();
    }

    public function home(Request $r)
    {
        return view('werewolf.home', ['me' => $this->me($r)]);
    }

    public function enter(Request $r)
    {
        $code = strtoupper(trim($r->validate(['code' => 'required|string|max:40'])['code']));
        $room = Room::where('code', $code)->first();
        if (!$room) {
            return back()->withErrors(['code' => 'Kode room tidak ditemukan.'])->withInput();
        }
        return redirect()->route('werewolf.join', $room->code);
    }

    public function join(Request $r, string $code)
    {
        $room = $this->findRoom($code);
        $me = $this->me($r);
        if ($me && $me->room_id === $room->id) {
            return redirect()->route('werewolf.room', $room->code);
        }
        return view('werewolf.join', compact('room'));
    }

    public function doJoin(Request $r, string $code)
    {
        $name = trim($r->validate(['name' => 'required|string|max:30'])['name']);
        if ($name === '') {
            return back()->withErrors(['name' => 'Nama tidak boleh kosong.'])->withInput();
        }

        $token = Str::random(40);

        try {
            DB::transaction(function () use ($code, $name, $token) {
                // Serialize joining against role shuffle and game start.
                $room = Room::where('code', strtoupper($code))
                    ->orWhere('share_token', $code)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($room->status !== 'waiting') {
                    throw new \RuntimeException('Permainan sudah dimulai atau selesai.');
                }

                if ($room->players()->where('name', $name)->exists()) {
                    throw new \RuntimeException('Nama sudah dipakai di room ini.');
                }

                $room->players()->create([
                    'name' => $name,
                    'access_token_hash' => hash('sha256', $token),
                    'joined_at' => now(),
                ]);

                // A late join changes the required deck size. Invalidate the old
                // waiting-room distribution so it cannot accidentally be started.
                if ($room->assignments()->exists()) {
                    $room->assignments()->delete();
                    $room->log('roles_reset', 'Assignment role dibatalkan karena pemain baru bergabung.');
                }
            }, 3);
        } catch (\RuntimeException $e) {
            return back()->withErrors(['name' => $e->getMessage()])->withInput();
        } catch (QueryException) {
            return back()->withErrors(['name' => 'Nama sudah dipakai di room ini.'])->withInput();
        }

        $room = Room::where('code', strtoupper($code))->orWhere('share_token', $code)->firstOrFail();

        return redirect()->route('werewolf.room', $room->code)
            ->withCookie(cookie('ww_player', $token, 60 * 24 * 7, '/werewolf'));
    }

    public function show(Request $r, ?string $code = null)
    {
        $p = $this->me($r);
        if (!$p) {
            return $code ? redirect()->route('werewolf.join', $code) : redirect()->route('werewolf.home');
        }
        if ($code && strtoupper($code) !== $p->room->code) {
            return redirect()->route('werewolf.join', $code);
        }
        if ($code && $p->room->status !== 'waiting') {
            return redirect()->route('werewolf.player');
        }
        return view('werewolf.player', ['p' => $p, 'live' => $this->live($p), 'lobby' => (bool) $code]);
    }

    public function state(Request $r)
    {
        $p = $this->me($r);
        if (!$p) {
            return response()->json(['error' => 'unauthorized'], 401);
        }
        return response()->json(['status' => $p->room->status, 'html' => $this->live($p)]);
    }

    private function live(RoomPlayer $p): string
    {
        $room = $p->room;
        $timer = $room->timer;
        $role = $room->status !== 'waiting' ? $p->assignment()->with('role')->first()?->role : null;
        $players = $room->players()->orderBy('joined_at')->get();
        // Pemain hanya butuh pilihannya sendiri; daftar lengkap hanya untuk Game Master.
        $myVote = $timer->phase_name === 'voting'
            ? GameVote::where('room_id', $room->id)->where('voting_round', $room->voting_round)
                ->where('voter_player_id', $p->id)->value('target_player_id')
            : null;
        $candidates = ($room->voting_open && $p->is_alive)
            ? $players->filter(fn ($x) => $x->is_alive && $x->id !== $p->id && (!$room->is_revote || in_array($x->id, $room->revote_ids ?? [])))
            : collect();
        $seer = $role?->key === 'seer'
            ? GameAction::with('target')->where('room_id', $room->id)->where('action_type', 'seer_check')
                ->where('actor_player_id', $p->id)->orderBy('id')->get()
            : collect();
        $all = ($room->status === 'finished' && $room->show_results)
            ? $room->assignments()->with(['player', 'role'])->get()
            : collect();

        // Pasangan Cupid: tampilkan nama pasangan kepada kedua pemain.
        $loverIds = $room->status !== 'waiting' ? $room->loverIds() : [];
        $lover = in_array((int) $p->id, $loverIds, true)
            ? $players->firstWhere('id', collect($loverIds)->first(fn ($i) => $i !== (int) $p->id))
            : null;

        return view('werewolf.player._live', [
            'p' => $p, 'room' => $room, 'timer' => $timer, 'role' => $role, 'players' => $players,
            'candidates' => $candidates, 'seer' => $seer, 'all' => $all, 'lover' => $lover,
            'myVote' => $myVote === null ? null : (int) $myVote,
        ])->render();
    }

    public function vote(Request $r)
    {
        $p = $this->me($r);
        abort_unless($p, 403);
        $room = $p->room;
        $t = $room->players()->find((int) $r->input('target_id'));

        $err = match (true) {
            $room->status !== 'started' || !$room->voting_open => 'Voting belum dibuka.',
            !$p->is_alive => 'Pemain mati tidak dapat voting.',
            !$t || !$t->is_alive || $t->id === $p->id => 'Kandidat tidak valid.',
            $room->is_revote && !in_array($t->id, $room->revote_ids ?? []) => 'Kandidat tidak termasuk revote.',
            default => null,
        };
        if ($err) {
            return response()->json(['error' => $err], 422);
        }

        DB::transaction(function () use ($room, $p, $t) {
            $v = GameVote::where('room_id', $room->id)->where('voter_player_id', $p->id)
                ->where('voting_round', $room->voting_round)->lockForUpdate()->first();
            if ($v) {
                if ($v->target_player_id === $t->id) {
                    return;
                }
                $old = $v->target->name;
                $v->update(['target_player_id' => $t->id]);
                $room->log('vote', "{$p->name} mengubah pilihan dari {$old} ke {$t->name}.");
            } else {
                GameVote::create(['room_id' => $room->id, 'voter_player_id' => $p->id, 'target_player_id' => $t->id, 'voting_round' => $room->voting_round]);
                $room->log('vote', "{$p->name} memilih {$t->name}.");
            }
        });

        return response()->json(['ok' => true]);
    }
}   
