<?php

namespace App\Http\Controllers\Werewolf;

use App\Http\Controllers\Controller;
use App\Models\Werewolf\GameAction;
use App\Models\Werewolf\GameTimer;
use App\Models\Werewolf\GameVote;
use App\Models\Werewolf\Room;
use App\Models\Werewolf\RoomPlayer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class GameMasterController extends Controller
{
    private function room(string $code): Room
    {
        $room = Room::forAdmin($code);
        abort_unless($room->status === 'started', 403, 'Permainan belum dimulai.');
        return $room->load('timer');
    }

    public function show(string $code)
    {
        $room = Room::forAdmin($code);
        if ($room->status === 'waiting') {
            return redirect()->route('werewolf.admin.roles', $room->code)
                ->withErrors(['roles' => 'Bagikan role dan mulai permainan terlebih dahulu.']);
        }

        $assignments = $room->assignments()->with(['player', 'role'])->get()->sortBy('player_id')->values();
        $alive = $assignments->filter(fn ($a) => $a->player->is_alive)->values();
        $rolesChecked = $room->events()->where('event_type', 'gm_roles_checked')->exists();
        $introDone = $room->events()->where('event_type', 'gm_intro_night_done')->exists();
        $nightResolved = $room->events()->where('event_type', 'night_result:' . $room->night_no)->exists();
        $pending = $room->pending_elimination_id ? $room->players()->find($room->pending_elimination_id) : null;
        $votesCount = GameVote::where('room_id', $room->id)
            ->where('voting_round', $room->voting_round)->count();

        $nightActions = GameAction::with(['actor', 'target'])->where('room_id', $room->id)
            ->where('night_no', $room->night_no)->get();
        $nightStep = $this->nextNightStep($alive, $nightActions);
        $seerResults = $nightActions->where('action_type', 'seer_check')->values();
        $protector = $nightStep === 'protector'
            ? $this->nextProtector($alive, $nightActions)
            : null;
        $seer = $nightStep === 'seer'
            ? $this->nextSeer($alive, $nightActions)
            : null;

        if (!$rolesChecked) {
            $step = 'roles';
        } elseif (!$introDone) {
            $step = 'intro';
        } elseif ($room->status === 'finished') {
            $step = 'finished';
        } elseif ($room->timer->phase_name === 'night') {
            $step = $nightResolved ? 'night-result' : 'night-actions';
        } elseif ($room->timer->phase_name === 'day') {
            $step = 'day';
        } elseif ($room->timer->phase_name === 'voting') {
            $step = $pending ? 'elimination' : (!$room->voting_open ? 'voting-result' : 'voting');
        } else {
            $step = 'day';
        }

        $lastNightEvent = $room->events()
            ->where('event_type', 'night_result:' . $room->night_no)
            ->latest('id')->first();

        return view('werewolf.admin.game-master', [
            'room' => $room,
            'assignments' => $assignments,
            'alive' => $alive,
            'step' => $step,
            'timer' => $room->timer,
            'rolesChecked' => $rolesChecked,
            'introDone' => $introDone,
            'nightResolved' => $nightResolved,
            'pending' => $pending,
            'votesCount' => $votesCount,
            'lastNightEvent' => $lastNightEvent,
            'seconds' => $room->timer->remaining(),
            'nightStep' => $nightStep,
            'seerResults' => $seerResults,
            'seer' => $seer,
            'protector' => $protector,
        ]);
    }

    private function nextNightStep($alive, $actions): string
    {
        $wolvesAlive = $alive->contains(fn ($a) => in_array($a->role->key, ['werewolf', 'alpha_werewolf'], true));
        if ($wolvesAlive && !$actions->contains(fn ($a) => $a->action_type === 'kill')) {
            return 'werewolf';
        }

        if ($this->nextSeer($alive, $actions)) {
            return 'seer';
        }

        if ($this->nextProtector($alive, $actions)) {
            return 'protector';
        }

        return 'resolve';
    }

    private function nextSeer($alive, $actions)
    {
        return $alive->first(function ($assignment) use ($actions) {
            return $assignment->role->key === 'seer'
                && !$actions->contains(fn ($action) => $action->action_type === 'seer_check'
                    && (int) $action->actor_player_id === (int) $assignment->player_id);
        });
    }

    private function nextProtector($alive, $actions)
    {
        return $alive->first(function ($assignment) use ($actions) {
            return in_array($assignment->role->key, ['doctor', 'bodyguard'], true)
                && !$actions->contains(fn ($action) => $action->action_type === 'protect'
                    && (int) $action->actor_player_id === (int) $assignment->player_id);
        });
    }

    public function confirmRoles(string $code)
    {
        $room = $this->room($code);
        $playerCount = $room->players()->count();
        $assignmentCount = $room->assignments()->count();

        if ($playerCount < 1 || $assignmentCount !== $playerCount) {
            return back()->withErrors(['roles' => 'Belum semua pemain memiliki role. Periksa pembagian role terlebih dahulu.']);
        }

        if (!$room->events()->where('event_type', 'gm_roles_checked')->exists()) {
            $room->log('gm_roles_checked', 'Moderator mengonfirmasi pemain sudah memeriksa role masing-masing.');
        }

        return redirect()->route('werewolf.admin.game-master', $room->code);
    }

    public function finishIntro(Request $request, string $code)
    {
        $room = $this->room($code);
        abort_unless($room->events()->where('event_type', 'gm_roles_checked')->exists(), 403, 'Pemeriksaan role belum dikonfirmasi.');

        if ($room->events()->where('event_type', 'gm_intro_night_done')->exists()) {
            return redirect()->route('werewolf.admin.game-master', $room->code);
        }

        $data = $request->validate(['seconds' => 'required|integer|min:1|max:10800']);

        DB::transaction(function () use ($room, $data) {
            $locked = Room::whereKey($room->id)->lockForUpdate()->firstOrFail();
            if ($locked->events()->where('event_type', 'gm_intro_night_done')->exists()) {
                return;
            }
            $locked->log('gm_intro_night_done', 'Malam pengenalan selesai. Belum ada eliminasi pada malam pertama.');
            $timer = $locked->timer()->lockForUpdate()->firstOrFail();
            $timer->setPhase('day', (int) $data['seconds']);
            $timer->run();
            $locked->update(['voting_open' => false, 'pending_elimination_id' => null]);
            $locked->log('phase', 'Diskusi pagi pertama dimulai.');
        }, 3);

        return redirect()->route('werewolf.admin.game-master', $room->code)->with('ok', 'Malam pengenalan selesai. Diskusi pagi dimulai.');
    }

    public function advance(Request $request, string $code)
    {
        $room = $this->room($code);
        $data = $request->validate([
            'phase' => 'required|in:night,day,voting',
            'seconds' => 'required|integer|min:1|max:10800',
        ]);

        DB::transaction(function () use ($room, $data) {
            $locked = Room::whereKey($room->id)->lockForUpdate()->firstOrFail();
            $timer = $locked->timer()->lockForUpdate()->firstOrFail();
            $previous = $timer->phase_name;
            $timer->setPhase($data['phase'], (int) $data['seconds']);

            if ($data['phase'] !== $previous) {
                if ($data['phase'] === 'night') {
                    $locked->update([
                        'night_no' => $locked->night_no + 1,
                        'announcement' => null,
                        'voting_open' => false,
                        'pending_elimination_id' => null,
                    ]);
                } elseif ($data['phase'] === 'voting') {
                    $locked->update([
                        'voting_open' => true,
                        'voting_round' => $locked->voting_round + 1,
                        'is_revote' => false,
                        'revote_ids' => null,
                        'pending_elimination_id' => null,
                    ]);
                } else {
                    $locked->update(['voting_open' => false, 'pending_elimination_id' => null]);
                }
                $locked->log('phase', 'Fase: ' . (GameTimer::LABELS[$data['phase']] ?? $data['phase']) . '.');
            }
            $timer->refresh()->run();
        }, 3);

        return redirect()->route('werewolf.admin.game-master', $room->code)
            ->with('ok', 'Tahap permainan diperbarui.');
    }

    public function saveNightAction(Request $request, string $code)
    {
        $room = $this->room($code);
        abort_unless($room->timer->phase_name === 'night', 403, 'Aksi hanya dapat dicatat pada fase malam.');
        abort_if($room->events()->where('event_type', 'night_result:' . $room->night_no)->exists(), 403, 'Hasil malam sudah diproses.');

        $data = $request->validate([
            'kind' => 'required|in:kill,seer,protect',
            'target' => 'required|integer',
        ]);
        $target = RoomPlayer::where('room_id', $room->id)->where('is_alive', true)->findOrFail($data['target']);
        $alive = $room->assignments()->with(['player', 'role'])->get()->filter(fn ($a) => $a->player->is_alive)->values();
        $actions = GameAction::where('room_id', $room->id)->where('night_no', $room->night_no)->get();

        if ($data['kind'] === 'kill') {
            abort_unless($alive->contains(fn ($a) => in_array($a->role->key, ['werewolf', 'alpha_werewolf'], true)), 403, 'Tidak ada Werewolf yang masih hidup.');
            $action = GameAction::firstOrNew([
                'room_id' => $room->id,
                'action_type' => 'kill',
                'night_no' => $room->night_no,
            ]);
            $action->target_player_id = $target->id;
            $action->actor_player_id = null;
            $action->result = null;
            $action->save();
        } elseif ($data['kind'] === 'seer') {
            $seer = $this->nextSeer($alive, $actions);
            abort_unless($seer, 403, 'Tidak ada Seer aktif yang menunggu aksi.');
            $action = new GameAction();
            $action->room_id = $room->id;
            $action->actor_player_id = $seer->player_id;
            $action->target_player_id = $target->id;
            $action->action_type = 'seer_check';
            $action->night_no = $room->night_no;

            $targetAssignment = $room->assignments()->with('role')->where('player_id', $target->id)->firstOrFail();
            $action->result = in_array($targetAssignment->role->key, ['werewolf', 'alpha_werewolf'], true)
                ? 'Werewolf'
                : 'Bukan Werewolf';
            $action->save();
        } else {
            $protector = $this->nextProtector($alive, $actions);
            abort_unless($protector, 403, 'Tidak ada Doctor atau Bodyguard aktif yang menunggu aksi.');
            $action = new GameAction();
            $action->room_id = $room->id;
            $action->actor_player_id = $protector->player_id;
            $action->target_player_id = $target->id;
            $action->action_type = 'protect';
            $action->night_no = $room->night_no;
            $action->save();
        }

        $message = match ($data['kind']) {
            'kill' => 'Pilihan Werewolf tersimpan. Panggil Seer berikutnya jika ada.',
            'seer' => 'Hasil pemeriksaan Seer tersimpan secara rahasia untuk moderator.',
            default => 'Pilihan perlindungan tersimpan.',
        };

        return redirect()->route('werewolf.admin.game-master', $room->code)->with('ok', $message);
    }

    public function resolveNight(Request $request, string $code)
    {
        $room = $this->room($code);
        abort_unless($room->timer->phase_name === 'night', 403, 'Fase saat ini bukan malam.');
        $data = $request->validate([
            'announce_name' => 'nullable|boolean',
            'reveal_role' => 'nullable|boolean',
        ]);
        $night = $room->night_no;

        DB::transaction(function () use ($room, $data, $night) {
            $locked = Room::whereKey($room->id)->lockForUpdate()->firstOrFail();
            if ($locked->events()->where('event_type', "night_result:$night")->exists()) {
                return;
            }

            $actions = GameAction::where('room_id', $locked->id)->where('night_no', $night)->get();
            $aliveAssignments = $locked->assignments()->with(['player', 'role'])->get()
                ->filter(fn ($assignment) => $assignment->player->is_alive)->values();
            abort_unless($this->nextNightStep($aliveAssignments, $actions) === 'resolve', 422,
                'Masih ada aksi role yang belum dicatat. Selesaikan aksi malam terlebih dahulu.');

            $kill = $actions->firstWhere('action_type', 'kill');
            $protectedIds = $actions->where('action_type', 'protect')->pluck('target_player_id')->map(fn ($id) => (int) $id);
            $announcement = 'Tidak ada korban tewas malam ini.';
            $log = "Malam $night: tidak ada korban.";

            if ($kill) {
                $victim = RoomPlayer::with('assignment.role')->where('room_id', $locked->id)->where('is_alive', true)->find($kill->target_player_id);
                if ($victim) {
                    $saved = $protectedIds->contains((int) $victim->id);
                    $kill->update(['result' => $saved ? 'saved' : 'killed']);
                    if ($saved) {
                        $log = "Malam $night: {$victim->name} diserang tetapi berhasil dilindungi.";
                    } else {
                        $victim->update(['is_alive' => false]);
                        $log = "Malam $night: {$victim->name} ({$victim->assignment->role->name}) tewas.";
                        $announcement = !empty($data['announce_name'])
                            ? "Malam ini {$victim->name} tewas" . (!empty($data['reveal_role']) ? " (role: {$victim->assignment->role->name})" : '') . '.'
                            : 'Ada korban tewas malam ini.';
                    }
                }
            }

            $locked->update(['announcement' => $announcement]);
            $locked->log("night_result:$night", $log);
            $locked->checkWinner();
        }, 3);

        return redirect()->route('werewolf.admin.game-master', $room->code)->with('ok', 'Hasil malam diproses.');
    }
}
