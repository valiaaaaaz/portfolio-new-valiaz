<?php

namespace App\Http\Controllers\Werewolf;

use App\Models\Werewolf\GameVote;
use App\Http\Controllers\Controller;
use App\Models\Werewolf\Role;
use App\Models\Werewolf\Room;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Str;

class AdminController extends Controller
{
    public function dashboard()
    {
        // Room selesai yang hasilnya sudah ditampilkan ke pemain tidak ditampilkan lagi.
        return view('werewolf.admin.dashboard', [
            'rooms' => Room::where('admin_id', Auth::id())
                ->whereNot(fn ($q) => $q->where('status', 'finished')->where('show_results', true))
                ->withCount('players')->latest()->get(),
        ]);
    }

    public function create(Request $r)
    {
        $name = $r->validate(['name' => 'required|string|max:60'])['name'];
        do {
            $code = substr(str_shuffle('ABCDEFGHJKLMNPQRSTUVWXYZ23456789'), 0, 6);
        } while (Room::where('code', $code)->exists());

        $room = Room::create(['admin_id' => Auth::id(), 'name' => $name, 'code' => $code, 'share_token' => Str::random(32)]);
        $room->timer()->create(['phase_name' => 'lobby']);
        $room->log('room', 'Room dibuat.');
        return redirect()->route('werewolf.admin.lobby', $room->code);
    }

    public function destroy(string $code)
    {
        $room = Room::forAdmin($code);
        $name = $room->name;
        $room->delete(); // pemain, role, vote, dan log ikut terhapus lewat foreign key cascade

        return redirect()->route('werewolf.admin.dashboard')->with('ok', "Room {$name} dihapus.");
    }

    // ---- katalog role (dashboard) -----------------------------------------

    public function roleCatalog()
    {
        return view('werewolf.admin.role-catalog', ['roles' => Role::orderBy('id')->get()]);
    }

    public function saveRoleCatalog(Request $r)
    {
        $data = $r->validate([
            'roles' => 'required|array|min:1',
            'roles.*.name' => 'required|string|max:40',
            'roles.*.description' => 'nullable|string|max:500',
            'roles.*.task_description' => 'nullable|string|max:500',
        ]);

        // Role dipakai semua room; jangan diubah saat ada permainan berjalan.
        if (Room::where('status', 'started')->exists()) {
            return back()->withErrors(['roles' => 'Role tidak bisa diubah saat ada permainan yang sedang berjalan.']);
        }

        $roles = Role::whereIn('id', array_keys($data['roles']))->get()->keyBy('id');
        foreach ($data['roles'] as $id => $values) {
            $roles->get((int) $id)?->update(Arr::only($values, ['name', 'description', 'task_description']));
        }

        return back()->with('ok', 'Role disimpan.');
    }

    // ---- lobby + jumlah role ----------------------------------------------

    public function lobby(string $code)
    {
        $room = Room::forAdmin($code);
        return view('werewolf.admin.lobby', [
            'room' => $room,
            'players' => $room->players()->orderBy('joined_at')->get(),
            'roles' => Role::orderBy('id')->get(),
            'qty' => $room->configs()->pluck('quantity', 'role_id'),
            'count' => $room->players()->count(),
            'assigned' => $room->assignments()->with(['player', 'role'])->get(),
        ]);
    }


    /**
     * Layar publik khusus proyektor. Tetap berada di middleware admin agar
     * data room tidak dapat diintip oleh pihak yang hanya mengetahui kode room.
     */
    public function projector(string $code)
    {
        $room = Room::forAdmin($code);
        return view('werewolf.admin.projector', ['room' => $room]);
    }

    /** Snapshot ringan untuk sinkronisasi layar proyektor secara offline/LAN. */


    public function projectorState(string $code)
    {
        $room = Room::forAdmin($code)->load('timer');

        $timer = $room->timer;

        $players = $room->players();

        $alive = (clone $players)->where('is_alive', true)->count();
        $total = (clone $players)->count();

        // Ambil suara pada ronde voting yang sedang berlangsung.
        $votes = GameVote::with(['voter', 'target'])
            ->where('room_id', $room->id)
            ->where('voting_round', $room->voting_round)
            ->orderBy('id')
            ->get();

        // Ambil daftar pemain yang memiliki role Mayor.
        $mayors = $room->assignments()
            ->whereHas('role', fn ($q) => $q->where('key', 'mayor'))
            ->pluck('player_id');

        // Kelompokkan suara berdasarkan pemain yang dipilih.
        $voteResults = $votes
            ->groupBy('target_player_id')
            ->map(function ($group) use ($mayors) {
                return [
                    'name' => optional($group->first()->target)->name ?? 'Pemain',
                    'votes' => $group->sum(function ($vote) use ($mayors) {
                        return $mayors->contains($vote->voter_player_id) ? 2 : 1;
                    }),
                ];
            })
            ->sortByDesc('votes')
            ->values()
            ->all();

        $event = $room->events()->latest('id')->first();

        return response()->json([
            'room' => [
                'name' => $room->name,
                'code' => $room->code,
                'status' => $room->status,
                'night' => (int) $room->night_no,
                'winner' => $room->winner,
                'winner_label' => $room->winnerLabel(),
                'announcement' => $room->announcement,
            ],

            'phase' => $timer->phase_name,
            'phase_label' => $timer->label(),

            'timer' => [
                'status' => $timer->status,
                'remaining' => $timer->remaining(),
                'ends_at' => $timer->ends_at?->timestamp,
            ],

            'players' => [
                'alive' => $alive,
                'total' => $total,
            ],

            'voting' => [
                'open' => (bool) $room->voting_open,
                'count' => $votes->count(),
                'results' => $voteResults,
                'revote' => (bool) $room->is_revote,
            ],

            'event' => $event ? [
                'id' => $event->id,
                'type' => $event->event_type,
            ] : null,

            'updated_at' => now()->timestamp,
        ]);
    }



    public function players(string $code)
    {
        $room = Room::forAdmin($code);
        $players = $room->players()->orderBy('joined_at')->get();

        return response()->json([
            'count' => $players->count(),
            'html' => view('werewolf.admin._players', ['players' => $players])->render(),
        ]);
    }

    /** Halaman role per-room sudah digabung ke lobby. */
    public function roles(string $code)
    {
        return redirect()->route('werewolf.admin.lobby', Room::forAdmin($code)->code);
    }

    public function saveRoles(Request $r, string $code)
    {
        $data = $r->validate([
            'action' => 'nullable|in:save,auto,shuffle',
            'roles' => 'required|array|min:1',
            'roles.*.quantity' => 'required|integer|min:0|max:100',
        ]);

        $shouldShuffle = $r->input('action') === 'shuffle';

        try {
            DB::transaction(function () use ($data, $code, $shouldShuffle) {
                // Lock room first. Joining and starting the room use the same lock,
                // so the player count cannot change halfway through assignment.
                $room = Room::where('code', strtoupper($code))
                    ->where('admin_id', Auth::id())
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($room->status !== 'waiting') {
                    throw ValidationException::withMessages([
                        'roles' => 'Komposisi dan assignment role hanya bisa diubah saat room masih waiting.',
                    ]);
                }

                $submittedIds = array_map('intval', array_keys($data['roles']));
                $roles = Role::whereIn('id', $submittedIds)->get()->keyBy('id');

                if ($roles->count() !== count(array_unique($submittedIds))) {
                    throw ValidationException::withMessages([
                        'roles' => 'Terdapat role yang tidak valid. Muat ulang halaman dan coba lagi.',
                    ]);
                }

                foreach ($data['roles'] as $id => $values) {
                    $room->configs()->updateOrCreate(
                        ['role_id' => (int) $id],
                        ['quantity' => (int) $values['quantity']]
                    );
                }

                if (($data['action'] ?? 'save') === 'auto') {
                    $playersNow = $room->players()->lockForUpdate()->get();
                    $playerCountNow = $playersNow->count();

                    if ($playerCountNow < 5) {
                        throw ValidationException::withMessages([
                            'roles' => 'Pengacakan otomatis membutuhkan minimal 5 pemain. Untuk jumlah lebih kecil, atur role secara manual.',
                        ]);
                    }

                    $roleByKey = $roles->keyBy('key');
                    $requiredKeys = ['werewolf', 'villager'];
                    $missing = array_values(array_filter($requiredKeys, fn ($key) => !$roleByKey->has($key)));
                    if ($missing) {
                        throw ValidationException::withMessages([
                            'roles' => 'Role inti belum tersedia di database: ' . implode(', ', $missing) . '. Pastikan 12 role sudah di-seed.',
                        ]);
                    }

                    $recommended = $this->recommendedRoleQuantities($playerCountNow, $roleByKey);
                    foreach ($recommended as $roleId => $quantity) {
                        $room->configs()->updateOrCreate(
                            ['role_id' => $roleId],
                            ['quantity' => $quantity]
                        );
                    }

                    // Remove old configs for roles no longer present in this recommendation.
                    $room->configs()->whereNotIn('role_id', array_keys($recommended))->update(['quantity' => 0]);
                    $room->assignments()->delete();
                    $room->log('roles_config', "Komposisi otomatis disesuaikan untuk {$playerCountNow} pemain.");
                    return;
                }

                if (!$shouldShuffle) {
                    return;
                }

                // Lock player rows and config rows for a consistent snapshot.
                $players = $room->players()->orderBy('id')->lockForUpdate()->get();
                $configs = $room->configs()->with('role')->lockForUpdate()->get();

                $playerCount = $players->count();
                $configuredCount = (int) $configs->sum('quantity');

                if ($playerCount < 1) {
                    throw ValidationException::withMessages([
                        'roles' => 'Belum ada pemain yang bergabung ke room ini.',
                    ]);
                }

                if ($configuredCount !== $playerCount) {
                    throw ValidationException::withMessages([
                        'roles' => "Total role ($configuredCount) harus sama persis dengan jumlah pemain ($playerCount).",
                    ]);
                }

                if ($configs->contains(fn ($config) => (int) $config->quantity < 0)) {
                    throw ValidationException::withMessages([
                        'roles' => 'Jumlah role tidak boleh negatif.',
                    ]);
                }

                $werewolfCount = $configs->filter(
                    fn ($config) => in_array($config->role->key, ['werewolf', 'alpha_werewolf'], true)
                )->sum('quantity');

                if ($werewolfCount < 1) {
                    throw ValidationException::withMessages([
                        'roles' => 'Komposisi harus memiliki minimal satu Werewolf atau Alpha Werewolf.',
                    ]);
                }

                // Do not silently overwrite an existing distribution. This also makes
                // a repeated/double POST harmless; an explicit reset is required first.
                if ($room->assignments()->lockForUpdate()->exists()) {
                    throw ValidationException::withMessages([
                        'roles' => 'Role sudah pernah dibagikan. Reset assignment terlebih dahulu sebelum mengacak ulang.',
                    ]);
                }

                // Expand quantities into a deck of role IDs.
                $deck = [];
                foreach ($configs as $config) {
                    for ($i = 0; $i < (int) $config->quantity; $i++) {
                        $deck[] = (int) $config->role_id;
                    }
                }

                if (count($deck) !== $playerCount) {
                    throw ValidationException::withMessages([
                        'roles' => 'Jumlah kartu role tidak cocok dengan jumlah pemain.',
                    ]);
                }

                // Fisher-Yates shuffle using cryptographically secure random_int().
                for ($i = count($deck) - 1; $i > 0; $i--) {
                    $j = random_int(0, $i);
                    [$deck[$i], $deck[$j]] = [$deck[$j], $deck[$i]];
                }

                foreach ($players->values() as $index => $player) {
                    $room->assignments()->create([
                        'player_id' => $player->id,
                        'role_id' => $deck[$index],
                    ]);
                }

                $room->log('roles', "Role berhasil diacak dan dibagikan kepada {$playerCount} pemain.");
            }, 3);
        } catch (ValidationException $e) {
            throw $e;
        }

        $successMessage = match ($data['action'] ?? 'save') {
            'shuffle' => 'Role berhasil diacak dan dibagikan secara privat.',
            'auto' => 'Komposisi otomatis berhasil disesuaikan dengan jumlah pemain. Kamu masih bisa mengubahnya secara manual.',
            default => 'Konfigurasi role disimpan.',
        };

        return back()->with('ok', $successMessage);
    }

    public function resetRoles(string $code)
    {
        DB::transaction(function () use ($code) {
            $room = Room::where('code', strtoupper($code))
                ->where('admin_id', Auth::id())
                ->lockForUpdate()
                ->firstOrFail();

            if ($room->status !== 'waiting') {
                abort(403, 'Assignment tidak dapat di-reset setelah permainan dimulai.');
            }

            $room->assignments()->delete();
            $room->log('roles_reset', 'Moderator mereset pembagian role.');
        }, 3);

        return back()->with('ok', 'Pembagian role direset. Kamu dapat mengacak ulang.');
    }

    public function start(string $code)
    {
        $gameStarted = DB::transaction(function () use ($code) {
            $room = Room::where('code', strtoupper($code))
                ->where('admin_id', Auth::id())
                ->lockForUpdate()
                ->firstOrFail();

            if ($room->status !== 'waiting') {
                abort(403, 'Room tidak lagi berada dalam status waiting.');
            }

            $players = $room->players()->lockForUpdate()->get();
            $assignments = $room->assignments()->lockForUpdate()->get();
            $playerCount = $players->count();

            if ($playerCount < 2 || $assignments->count() !== $playerCount) {
                return null;
            }

            // Ensure every current player has exactly one assignment and no stale
            // assignment points to a player outside this room.
            $playerIds = $players->pluck('id')->sort()->values()->all();
            $assignedPlayerIds = $assignments->pluck('player_id')->sort()->values()->all();

            if ($playerIds !== $assignedPlayerIds) {
                return null;
            }

            $room->update(['status' => 'started', 'night_no' => 1]);
            $room->timer->setPhase('night', 0);
            $room->log('phase', 'Permainan dimulai. Fase: Night 1.');

            return $room->code;
        }, 3);

        if (!$gameStarted) {
            return back()->withErrors([
                'roles' => 'Acak role terlebih dahulu. Setiap pemain harus memiliki tepat satu role sebelum permainan dimulai.',
            ]);
        }

        return redirect()->route('werewolf.admin.game-master', $gameStarted);
    }

    /**
     * Dynamic, conservative role curve. Werewolf + Alpha is kept around 25-30%
     * of the lobby. Village power roles are unlocked gradually as the lobby grows.
     */
    private function recommendedRoleQuantities(int $players, $roleByKey): array
    {
        $quantities = [];
        foreach ($roleByKey as $role) {
            $quantities[$role->id] = 0;
        }

        // Roughly one Werewolf per four players. A 5-player lobby starts with one;
        // from 6 players onward the curve naturally adds a second Werewolf.
        $wolfTotal = max(1, intdiv($players + 2, 4));
        $alphaCount = ($players >= 12 && $roleByKey->has('alpha_werewolf')) ? 1 : 0;
        $regularWolves = $wolfTotal - $alphaCount;

        $set = function (string $key, int $quantity) use (&$quantities, $roleByKey): void {
            if ($quantity > 0 && !$roleByKey->has($key)) {
                throw ValidationException::withMessages([
                    'roles' => "Role {$key} belum tersedia di database. Pastikan katalog role sudah lengkap.",
                ]);
            }
            if ($roleByKey->has($key)) {
                $quantities[$roleByKey->get($key)->id] = $quantity;
            }
        };

        $set('werewolf', $regularWolves);
        $set('alpha_werewolf', $alphaCount);
        $set('seer', $players >= 6 ? 1 : 0);
        $set('doctor', $players >= 7 ? 1 : 0);
        $set('hunter', $players >= 9 ? 1 : 0);
        $set('witch', $players >= 12 ? 1 : 0);
        $set('bodyguard', $players >= 14 ? 1 : 0);
        $set('mayor', $players >= 16 ? 1 : 0);
        $set('cupid', $players >= 18 ? 1 : 0);
        $set('jester', $players >= 20 ? 1 : 0);
        $set('serial_killer', $players >= 22 ? 1 : 0);

        $used = array_sum($quantities);
        $villagers = $players - $used;
        if ($villagers < 2) {
            throw ValidationException::withMessages([
                'roles' => 'Jumlah pemain terlalu kecil untuk komposisi role otomatis ini. Silakan gunakan konfigurasi manual.',
            ]);
        }
        $set('villager', $villagers);

        return $quantities;
    }

}
