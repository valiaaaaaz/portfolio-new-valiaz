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
    private const WOLVES = ['werewolf', 'alpha_werewolf'];

    private function room(string $code): Room
    {
        $room = Room::forAdmin($code);
        abort_unless($room->status === 'started', 403, 'Permainan belum dimulai.');
        return $room->load('timer');
    }

    private function go(Room $room, string $msg)
    {
        return redirect()->route('werewolf.admin.game-master', $room->code)->with('ok', $msg);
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
        $votes = $this->currentVotes($room);

        $nightActions = GameAction::with(['actor', 'target'])->where('room_id', $room->id)
            ->where('night_no', $room->night_no)->get();
        $potions = $this->potions($room->id);
        $nightStep = $this->nextNightStep($alive, $nightActions, $potions);
        $hunter = $room->pendingHunters()->first();
        $loverIds = $room->loverIds();

        $step = match (true) {
            $room->status === 'finished' => 'finished',
            !$rolesChecked => 'roles',
            !$introDone => 'intro',
            (bool) $hunter => 'hunter',
            $room->timer->phase_name === 'night' => $nightResolved ? 'night-result' : 'night-actions',
            $room->timer->phase_name === 'voting' => $pending ? 'elimination' : (!$room->voting_open ? 'voting-result' : 'voting'),
            default => 'day',
        };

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
            'votes' => $votes,
            'votesCount' => $votes->count(),
            'lastNightEvent' => $room->events()->where('event_type', 'night_result:' . $room->night_no)->latest('id')->first(),
            'seconds' => $room->timer->remaining(),
            'nightStep' => $nightStep,
            'seerResults' => $nightActions->where('action_type', 'seer_check')->values(),
            'seer' => $this->nextSeer($alive, $nightActions),
            'protector' => $this->nextProtector($alive, $nightActions),
            'potions' => $potions,
            'wolfVictim' => $nightActions->firstWhere('action_type', 'kill')?->target?->name,
            'hunter' => $hunter,
            'cupidNeeded' => !$loverIds && $assignments->contains(fn ($a) => $a->role->key === 'cupid'),
            'loverNames' => $room->players()->whereIn('id', $loverIds)->pluck('name'),
        ]);
    }

    // ---- urutan aksi malam -------------------------------------------------

    private function nextNightStep($alive, $actions, array $potions): string
    {
        $has = fn (array $keys) => $alive->contains(fn ($a) => in_array($a->role->key, $keys, true));
        $did = fn (string $type) => $actions->contains(fn ($a) => $a->action_type === $type);

        return match (true) {
            $has(self::WOLVES) && !$did('kill') => 'werewolf',
            $has(['serial_killer']) && !$did('sk_kill') => 'serial_killer',
            (bool) $this->nextSeer($alive, $actions) => 'seer',
            (bool) $this->nextProtector($alive, $actions) => 'protector',
            (bool) $this->nextWitch($alive, $actions, $potions) => 'witch',
            default => 'resolve',
        };
    }

    private function pending($alive, $actions, array $roles, array $types)
    {
        return $alive->first(fn ($a) => in_array($a->role->key, $roles, true)
            && !$actions->contains(fn ($x) => in_array($x->action_type, $types, true)
                && (int) $x->actor_player_id === (int) $a->player_id));
    }

    private function nextSeer($alive, $actions)
    {
        return $this->pending($alive, $actions, ['seer'], ['seer_check']);
    }

    private function nextProtector($alive, $actions)
    {
        return $this->pending($alive, $actions, ['doctor', 'bodyguard'], ['protect']);
    }

    private function nextWitch($alive, $actions, array $potions)
    {
        return ($potions['heal'] || $potions['poison'])
            ? $this->pending($alive, $actions, ['witch'], ['witch_heal', 'witch_poison', 'witch_skip'])
            : null;
    }

    /** Ramuan Witch yang masih tersedia (masing-masing sekali per game). */
    private function potions(int $roomId): array
    {
        $used = GameAction::where('room_id', $roomId)
            ->whereIn('action_type', ['witch_heal', 'witch_poison'])->pluck('action_type');

        return ['heal' => !$used->contains('witch_heal'), 'poison' => !$used->contains('witch_poison')];
    }

    // ---- tahap awal --------------------------------------------------------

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

        $hasCupid = $room->assignments()->whereHas('role', fn ($q) => $q->where('key', 'cupid'))->exists();
        if ($hasCupid && !$room->loverIds()) {
            return back()->withErrors(['roles' => 'Cupid belum memilih pasangan.']);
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

        return $this->go($room, 'Malam pengenalan selesai. Diskusi pagi dimulai.');
    }

    public function advance(Request $request, string $code)
    {
        $room = $this->room($code);
        abort_if($room->pendingHunters()->isNotEmpty(), 403, 'Hunter belum menembak.');
        $data = $request->validate([
            'phase' => 'required|in:night,day,voting',
            'seconds' => 'required|integer|min:1|max:10800',
        ]);

        // Hari pertama (setelah malam pengenalan) tidak ada voting.
        abort_if(
            $data['phase'] === 'voting' && (int) $room->night_no === 1,
            403,
            'Tidak ada voting pada hari pertama.'
        );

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

        return $this->go($room, 'Tahap permainan diperbarui.');
    }

    // ---- malam -------------------------------------------------------------

    public function saveNightAction(Request $request, string $code)
    {
        $room = $this->room($code);
        abort_unless($room->timer->phase_name === 'night', 403, 'Aksi hanya dapat dicatat pada fase malam.');
        abort_if($room->events()->where('event_type', 'night_result:' . $room->night_no)->exists(), 403, 'Hasil malam sudah diproses.');

        $data = $request->validate([
            'kind' => 'required|in:kill,seer,protect,sk,witch,cupid',
            'target' => 'required_unless:kind,witch|nullable|integer',
            'target2' => 'required_if:kind,cupid|nullable|integer|different:target',
            'heal' => 'nullable|boolean',
            'poison' => 'nullable|integer',
        ]);
        $kind = $data['kind'];

        $alive = $room->assignments()->with(['player', 'role'])->get()->filter(fn ($a) => $a->player->is_alive)->values();
        $actions = GameAction::where('room_id', $room->id)->where('night_no', $room->night_no)->get();
        $potions = $this->potions($room->id);
        $base = ['room_id' => $room->id, 'night_no' => $room->night_no];
        $target = fn ($id) => RoomPlayer::where('room_id', $room->id)->where('is_alive', true)->findOrFail((int) $id);

        if ($kind === 'cupid') {
            $cupid = $alive->first(fn ($a) => $a->role->key === 'cupid');
            abort_unless($cupid && (int) $room->night_no === 1 && !$room->loverIds(), 403, 'Cupid tidak aktif atau pasangan sudah dipilih.');
            foreach ([$data['target'], $data['target2']] as $id) {
                GameAction::create($base + ['actor_player_id' => $cupid->player_id, 'target_player_id' => $target($id)->id, 'action_type' => 'cupid_link']);
            }
            return $this->go($room, 'Pasangan tersimpan.');
        }

        if ($kind === 'kill') {
            abort_unless($alive->contains(fn ($a) => in_array($a->role->key, self::WOLVES, true)), 403, 'Tidak ada Werewolf yang masih hidup.');
            GameAction::updateOrCreate($base + ['action_type' => 'kill'], ['actor_player_id' => null, 'target_player_id' => $target($data['target'])->id, 'result' => null]);
        } elseif ($kind === 'sk') {
            $sk = $alive->first(fn ($a) => $a->role->key === 'serial_killer');
            abort_unless($sk, 403, 'Tidak ada Serial Killer yang masih hidup.');
            GameAction::updateOrCreate($base + ['action_type' => 'sk_kill'], ['actor_player_id' => $sk->player_id, 'target_player_id' => $target($data['target'])->id, 'result' => null]);
        } elseif ($kind === 'seer') {
            $seer = $this->nextSeer($alive, $actions);
            abort_unless($seer, 403, 'Tidak ada Seer aktif yang menunggu aksi.');
            $t = $target($data['target']);
            $role = $room->assignments()->with('role')->where('player_id', $t->id)->firstOrFail()->role;
            GameAction::create($base + [
                'actor_player_id' => $seer->player_id, 'target_player_id' => $t->id, 'action_type' => 'seer_check',
                'result' => in_array($role->key, self::WOLVES, true) ? 'Werewolf' : 'Bukan Werewolf',
            ]);
        } elseif ($kind === 'protect') {
            $protector = $this->nextProtector($alive, $actions);
            abort_unless($protector, 403, 'Tidak ada Doctor atau Bodyguard aktif yang menunggu aksi.');
            GameAction::create($base + ['actor_player_id' => $protector->player_id, 'target_player_id' => $target($data['target'])->id, 'action_type' => 'protect']);
        } else { // witch
            $witch = $this->nextWitch($alive, $actions, $potions);
            abort_unless($witch, 403, 'Tidak ada Witch aktif yang menunggu aksi.');
            $kill = $actions->firstWhere('action_type', 'kill');
            $used = false;
            if (!empty($data['heal'])) {
                abort_unless($potions['heal'] && $kill, 422, 'Ramuan penyembuh tidak tersedia atau tidak ada korban.');
                GameAction::create($base + ['actor_player_id' => $witch->player_id, 'target_player_id' => $kill->target_player_id, 'action_type' => 'witch_heal']);
                $used = true;
            }
            if (!empty($data['poison'])) {
                abort_unless($potions['poison'], 422, 'Ramuan racun sudah terpakai.');
                GameAction::create($base + ['actor_player_id' => $witch->player_id, 'target_player_id' => $target($data['poison'])->id, 'action_type' => 'witch_poison']);
                $used = true;
            }
            if (!$used) {
                GameAction::create($base + ['actor_player_id' => $witch->player_id, 'target_player_id' => $witch->player_id, 'action_type' => 'witch_skip']);
            }
        }

        return $this->go($room, match ($kind) {
            'kill' => 'Pilihan Werewolf tersimpan.',
            'sk' => 'Pilihan Serial Killer tersimpan.',
            'seer' => 'Hasil pemeriksaan Seer tersimpan secara rahasia untuk moderator.',
            'witch' => 'Keputusan Witch tersimpan.',
            default => 'Pilihan perlindungan tersimpan.',
        });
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
                ->filter(fn ($a) => $a->player->is_alive)->values();
            abort_unless($this->nextNightStep($aliveAssignments, $actions, $this->potions($locked->id)) === 'resolve', 422,
                'Masih ada aksi role yang belum dicatat. Selesaikan aksi malam terlebih dahulu.');

            $ids = fn (string $type) => $actions->where('action_type', $type)->pluck('target_player_id')->map(fn ($i) => (int) $i);
            $protected = $ids('protect');
            $healed = $ids('witch_heal');

            // Serangan Werewolf & Serial Killer gagal bila dilindungi; Witch hanya menyembuhkan korban Werewolf.
            $toKill = [];
            $failed = false;
            foreach (['kill', 'sk_kill'] as $type) {
                $a = $actions->firstWhere('action_type', $type);
                if (!$a) {
                    continue;
                }
                $t = (int) $a->target_player_id;
                $saved = $protected->contains($t) || ($type === 'kill' && $healed->contains($t));
                $a->update(['result' => $saved ? 'saved' : 'killed']);
                if ($saved) {
                    $failed = true;
                } else {
                    $toKill[] = $t;
                }
            }

            // Racun Witch tidak bisa dilindungi.
            $dead = $locked->eliminate(array_unique(array_merge($toKill, $ids('witch_poison')->all())));

            $label = fn ($p) => "{$p->name} ({$p->assignment->role->name})";
            $log = $dead->isEmpty()
                ? "Malam $night: tidak ada korban."
                : "Malam $night: " . $dead->map($label)->implode(', ') . ' tewas.';
            $log .= $failed ? ' Ada serangan yang berhasil digagalkan.' : '';

            $announcement = match (true) {
                $dead->isEmpty() => 'Tidak ada korban tewas malam ini.',
                !empty($data['announce_name']) => 'Malam ini ' . $dead->map(fn ($p) => $p->name . (!empty($data['reveal_role']) ? " (role: {$p->assignment->role->name})" : ''))->implode(', ') . ' tewas.',
                default => 'Ada korban tewas malam ini.',
            };

            $locked->update(['announcement' => $announcement]);
            $locked->log("night_result:$night", $log);
            $locked->checkWinner();
        }, 3);

        return $this->go($room, 'Hasil malam diproses.');
    }

    // ---- hunter ------------------------------------------------------------

    public function hunterShoot(Request $request, string $code)
    {
        $room = $this->room($code);
        $hunter = $room->pendingHunters()->first();
        abort_unless($hunter, 403, 'Tidak ada Hunter yang menunggu tembakan.');
        $data = $request->validate(['target' => 'required|integer']);
        $target = RoomPlayer::where('room_id', $room->id)->where('is_alive', true)->findOrFail($data['target']);

        DB::transaction(function () use ($room, $hunter, $target) {
            GameAction::create([
                'room_id' => $room->id, 'actor_player_id' => $hunter->player_id, 'target_player_id' => $target->id,
                'action_type' => 'hunter_shot', 'night_no' => $room->night_no,
            ]);
            $dead = $room->eliminate([$target->id]);
            $room->update(['announcement' => trim($room->announcement . " Hunter {$hunter->player->name} menembak {$dead->pluck('name')->implode(', ')}.")]);
            $room->log('hunter', "Hunter {$hunter->player->name} menembak " . $dead->map(fn ($p) => "{$p->name} ({$p->assignment->role->name})")->implode(', ') . '.');
            $room->checkWinner();
        }, 3);

        return $this->go($room, 'Tembakan Hunter diproses.');
    }

    // ---- voting ------------------------------------------------------------

    public function closeVoting(string $code)
    {
        $room = $this->room($code);
        if (!$room->voting_open) {
            return back()->withErrors(['voting' => 'Voting tidak sedang dibuka.']);
        }

        // Suara Mayor bernilai dua.
        $mayors = $room->assignments()->whereHas('role', fn ($q) => $q->where('key', 'mayor'))->pluck('player_id');
        $count = GameVote::where('room_id', $room->id)->where('voting_round', $room->voting_round)->get()
            ->groupBy('target_player_id')
            ->map(fn ($v) => $v->sum(fn ($x) => $mayors->contains($x->voter_player_id) ? 2 : 1))
            ->sortDesc();
        $names = fn ($ids) => RoomPlayer::whereIn('id', $ids)->pluck('name')->implode(', ');

        if ($count->isEmpty()) {
            $room->update(['voting_open' => false, 'announcement' => 'Tidak ada suara. Tidak ada eliminasi.']);
            $room->log('vote', 'Voting ditutup: tidak ada suara.');
            return back()->with('ok', 'Tidak ada suara, tidak ada eliminasi.');
        }

        $top = $count->first();
        $leaders = $count->filter(fn ($c) => $c === $top)->keys()->values();

        if ($leaders->count() === 1) {
            $room->update(['voting_open' => false, 'pending_elimination_id' => $leaders[0]]);
            $room->log('vote', 'Voting ditutup. Suara terbanyak: ' . $names($leaders) . " ($top suara).");
            return back()->with('ok', 'Suara terbanyak: ' . $names($leaders) . '. Konfirmasi eliminasi.');
        }

        if (!$room->is_revote) { // seri pertama -> satu kali revote khusus yang seri
            $room->update(['voting_round' => $room->voting_round + 1, 'is_revote' => true, 'revote_ids' => $leaders->all(),
                'voting_open' => true, 'announcement' => 'Hasil seri. Revote untuk: ' . $names($leaders) . '.']);
            $room->log('vote', 'Seri antara ' . $names($leaders) . '. Revote dibuka.');
            return back()->with('ok', 'Seri. Revote dibuka untuk: ' . $names($leaders) . '.');
        }

        $room->update(['voting_open' => false, 'announcement' => 'Revote masih seri. Tidak ada eliminasi.']);
        $room->log('vote', 'Revote masih seri. Tidak ada eliminasi.');
        return back()->with('ok', 'Revote masih seri, tidak ada eliminasi.');
    }

    public function confirmElimination(Request $r, string $code)
    {
        $room = $this->room($code);
        if (!$room->pending_elimination_id) {
            return back()->withErrors(['voting' => 'Tidak ada kandidat eliminasi. Tutup voting dulu.']);
        }
        $p = RoomPlayer::with('assignment.role')->findOrFail($room->pending_elimination_id);
        $room->update(['pending_elimination_id' => null]);
        $dead = $room->eliminate([$p->id]);

        $msg = $dead->map(fn ($d) => $d->name . ($r->boolean('reveal_role') ? " (role: {$d->assignment->role->name})" : ''))->implode(' dan ')
            . ' dieliminasi berdasarkan voting' . ($dead->count() > 1 ? ' (pasangan ikut tewas)' : '') . '.';
        $room->update(['announcement' => $msg]);
        $room->log('elimination', $dead->map(fn ($d) => "{$d->name} ({$d->assignment->role->name})")->implode(', ') . ' dieliminasi voting.');

        // Jester menang bila tereliminasi lewat voting.
        if ($p->assignment->role->key === 'jester') {
            $room->finish('jester');
            $w = 'jester';
        } else {
            $w = $room->checkWinner();
        }

        return $this->go($room, $msg . ($w ? ' Permainan selesai: ' . Room::WINNERS[$w] . ' menang.' : ''));
    }

    public function votes(string $code)
    {
        $room = Room::forAdmin($code);

        $votes = $this->currentVotes($room);

        return response()->json([
            'count' => $votes->count(),
            'html' => view('werewolf.admin._vote_rows', ['votes' => $votes])->render(),
        ]);
    }

    private function currentVotes(Room $room)
    {
        return GameVote::with(['voter', 'target'])->where('room_id', $room->id)
            ->where('voting_round', $room->voting_round)->orderBy('id')->get();
    }

    // ---- akhir -------------------------------------------------------------

    public function end(string $code)
    {
        $room = $this->room($code);
        $room->finish(null);
        return $this->go($room, 'Permainan diakhiri.');
    }

    public function reveal(string $code)
    {
        $room = Room::forAdmin($code);
        abort_unless($room->status === 'finished', 403);
        $room->update(['show_results' => true]);
        return $this->go($room, 'Hasil akhir ditampilkan ke semua pemain.');
    }
}
