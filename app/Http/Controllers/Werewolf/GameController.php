<?php

namespace App\Http\Controllers\Werewolf;

use App\Http\Controllers\Controller;
use App\Models\Werewolf\GameAction;
use App\Models\Werewolf\GamePlayer;
use App\Models\Werewolf\GameTimer;
use App\Models\Werewolf\GameVote;
use App\Models\Werewolf\Room;
use App\Models\Werewolf\RoomPlayer;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;

class GameController extends Controller
{
    private function started(string $code): Room
    {
        $room = Room::forAdmin($code);
        abort_unless($room->status === 'started', 403);
        return $room;
    }

    private function data(Room $room): array
    {
        $timer = $room->timer;
        $gp = $room->assignments()->with(['player', 'role'])->get()->sortBy('player_id')->values();
        $votes = GameVote::with(['voter', 'target'])->where('room_id', $room->id)->where('voting_round', $room->voting_round)->get();

        return [
            'room' => $room, 'timer' => $timer, 'gp' => $gp,
            'alive' => $gp->filter(fn ($g) => $g->player->is_alive)->values(),
            'votes' => $votes,
            'tally' => $votes->groupBy('target_player_id')
                ->map(fn ($v) => ['name' => $v->first()->target->name, 'count' => $v->count()])
                ->sortByDesc('count')->values(),
            'pending' => $room->pending_elimination_id ? RoomPlayer::find($room->pending_elimination_id) : null,
            'events' => $room->events()->orderByDesc('id')->limit(15)->get(),
            'over' => $timer->status === 'running' && $timer->remaining() <= 0,
            'phases' => Arr::except(GameTimer::LABELS, ['lobby']),
            'seerLog' => GameAction::with(['actor', 'target'])->where('room_id', $room->id)
                ->where('action_type', 'seer_check')->orderByDesc('id')->get(),
        ];
    }

    public function show(string $code)
    {
        $room = Room::forAdmin($code);
        if ($room->status === 'waiting') {
            return redirect()->route('werewolf.admin.roles', $room->code)->withErrors(['roles' => 'Mulai permainan dulu.']);
        }
        return view('werewolf.admin.game', $this->data($room));
    }

    public function live(string $code)
    {
        return response()->json(['html' => view('werewolf.admin.game._live', $this->data(Room::forAdmin($code)))->render()]);
    }

    public function phase(Request $r, string $code)
    {
        $room = $this->started($code);
        $d = $r->validate(['phase' => 'required|in:night,day,voting,finished', 'minutes' => 'nullable|integer|min:0|max:180', 'seconds' => 'nullable|integer|min:0|max:59']);

        if ($d['phase'] === 'finished') {
            $room->finish(null);
            return back()->with('ok', 'Permainan diakhiri.');
        }

        $prev = $room->timer->phase_name;
        $room->timer->setPhase($d['phase'], ($d['minutes'] ?? 0) * 60 + ($d['seconds'] ?? 0));

        if ($d['phase'] !== $prev) { // ganti durasi di fase yang sama tidak mengulang ronde/malam
            $up = ['voting_open' => false, 'pending_elimination_id' => null];
            if ($d['phase'] === 'night') {
                $up += ['night_no' => $room->night_no + 1, 'announcement' => null];
            }
            if ($d['phase'] === 'voting') {
                $up = ['voting_open' => true, 'voting_round' => $room->voting_round + 1, 'is_revote' => false, 'revote_ids' => null, 'pending_elimination_id' => null];
            }
            $room->update($up);
            $room->log('phase', 'Fase: ' . GameTimer::LABELS[$d['phase']] . ($d['phase'] === 'night' ? ' ' . $room->night_no : '') . '.');
        }
        return back()->with('ok', 'Fase diperbarui.');
    }

    public function timer(Request $r, string $code)
    {
        $t = $this->started($code)->timer;
        match ($r->input('do')) {
            'start', 'resume' => $t->run() ?: session()->flash('errors', null),
            'pause' => $t->pause(),
            'reset' => $t->reset(),
            default => null,
        };
        if (in_array($r->input('do'), ['start', 'resume']) && $t->status !== 'running') {
            return back()->withErrors(['timer' => 'Atur durasi dulu (durasi 0 tidak bisa dijalankan).']);
        }
        return back();
    }

    public function night(Request $r, string $code)
    {
        $room = $this->started($code);
        if ($room->timer->phase_name !== 'night') {
            return back()->withErrors(['night' => 'Fase saat ini bukan Night.']);
        }
        $n = $room->night_no;
        if ($room->events()->where('event_type', "night_result:$n")->exists()) {
            return back()->withErrors(['night' => "Malam $n sudah dikonfirmasi."]);
        }
        $d = $r->validate(['kill' => 'nullable|integer', 'protect' => 'nullable|integer']);
        $kill = ($d['kill'] ?? null) ? (int) $d['kill'] : null;
        $prot = ($d['protect'] ?? null) ? (int) $d['protect'] : null;

        $alive = $room->players()->where('is_alive', true)->pluck('id');
        if (($kill && !$alive->contains($kill)) || ($prot && !$alive->contains($prot))) {
            return back()->withErrors(['night' => 'Target harus pemain yang masih hidup.']);
        }

        $msg = 'Tidak ada korban malam ini.';
        $log = "Malam $n: tidak ada korban.";
        if ($prot) {
            GameAction::create(['room_id' => $room->id, 'target_player_id' => $prot, 'action_type' => 'protect', 'night_no' => $n]);
        }
        if ($kill) {
            $saved = $kill === $prot;
            GameAction::create(['room_id' => $room->id, 'target_player_id' => $kill, 'action_type' => 'kill', 'night_no' => $n, 'result' => $saved ? 'saved' : 'killed']);
            $victim = RoomPlayer::with('assignment.role')->find($kill);
            if ($saved) {
                $log = "Malam $n: {$victim->name} diserang tetapi dilindungi Doctor.";
            } else {
                $victim->update(['is_alive' => false]);
                $log = "Malam $n: {$victim->name} ({$victim->assignment->role->name}) tewas.";
                $msg = $r->boolean('announce_name')
                    ? "Malam ini {$victim->name} tewas" . ($r->boolean('reveal_role') ? " (role: {$victim->assignment->role->name})" : '') . '.'
                    : 'Ada korban tewas malam ini.';
            }
        }
        $room->update(['announcement' => $msg]);
        $room->log("night_result:$n", $log);
        $w = $room->checkWinner();

        return back()->with('ok', 'Hasil malam dikonfirmasi.' . ($w ? ' Permainan selesai: ' . ($w === 'village' ? 'Village' : 'Werewolf') . ' menang.' : ''));
    }

    public function seer(Request $r, string $code)
    {
        $room = $this->started($code);
        $d = $r->validate(['seer' => 'required|integer', 'target' => 'required|integer']);
        $seer = GamePlayer::with('role')->where('room_id', $room->id)->where('player_id', $d['seer'])->first();
        $tg = GamePlayer::with('role')->where('room_id', $room->id)->where('player_id', $d['target'])->first();
        if (!$seer || !$tg || $seer->role->key !== 'seer') {
            return back()->withErrors(['seer' => 'Seer atau target tidak valid.']);
        }
        GameAction::create([
            'room_id' => $room->id, 'actor_player_id' => $seer->player_id, 'target_player_id' => $tg->player_id,
            'action_type' => 'seer_check', 'night_no' => $room->night_no,
            'result' => in_array($tg->role->key, ['werewolf', 'alpha_werewolf'], true) ? 'Werewolf' : 'Village (bukan Werewolf)',
        ]);
        return back()->with('ok', 'Hasil pemeriksaan Seer dicatat.');
    }

    public function closeVoting(string $code)
    {
        $room = $this->started($code);
        if (!$room->voting_open) {
            return back()->withErrors(['voting' => 'Voting tidak sedang dibuka.']);
        }
        $count = GameVote::where('room_id', $room->id)->where('voting_round', $room->voting_round)->get()
            ->countBy('target_player_id')->sortDesc();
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
        $room = $this->started($code);
        if (!$room->pending_elimination_id) {
            return back()->withErrors(['voting' => 'Tidak ada kandidat eliminasi. Tutup voting dulu.']);
        }
        $p = RoomPlayer::with('assignment.role')->find($room->pending_elimination_id);
        $p->update(['is_alive' => false]);
        $msg = "{$p->name} dieliminasi berdasarkan voting" . ($r->boolean('reveal_role') ? " (role: {$p->assignment->role->name})" : '') . '.';
        $room->update(['pending_elimination_id' => null, 'announcement' => $msg]);
        $room->log('elimination', "{$p->name} ({$p->assignment->role->name}) dieliminasi voting.");
        $w = $room->checkWinner();

        return back()->with('ok', $msg . ($w ? ' Permainan selesai: ' . ($w === 'village' ? 'Village' : 'Werewolf') . ' menang.' : ''));
    }

    public function end(string $code)
    {
        $this->started($code)->finish(null);
        return back()->with('ok', 'Permainan diakhiri.');
    }

    public function reveal(string $code)
    {
        $room = Room::forAdmin($code);
        abort_unless($room->status === 'finished', 403);
        $room->update(['show_results' => true]);
        return back()->with('ok', 'Hasil akhir ditampilkan ke semua pemain.');
    }
}
