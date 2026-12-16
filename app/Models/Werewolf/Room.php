<?php

namespace App\Models\Werewolf;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;

class Room extends Model
{
    public const WINNERS = [
        'village' => 'Village',
        'werewolf' => 'Werewolf',
        'lovers' => 'Pasangan (Lovers)',
        'jester' => 'Jester',
        'serial_killer' => 'Serial Killer',
    ];

    protected $guarded = [];

    protected $casts = [
        'voting_open' => 'bool',
        'is_revote' => 'bool',
        'show_results' => 'bool',
        'revote_ids' => 'array',
    ];

    public function players()
    {
        return $this->hasMany(RoomPlayer::class);
    }

    public function assignments()
    {
        return $this->hasMany(GamePlayer::class);
    }

    public function configs()
    {
        return $this->hasMany(RoomRoleConfig::class);
    }

    public function timer()
    {
        return $this->hasOne(GameTimer::class);
    }

    public function events()
    {
        return $this->hasMany(GameEvent::class);
    }

    public static function forAdmin(string $code): self
    {
        return static::where('code', strtoupper($code))
            ->where('admin_id', Auth::id())
            ->firstOrFail();
    }

    public function log(string $type, string $description): void
    {
        $this->events()->create([
            'event_type' => $type,
            'description' => $description,
        ]);
    }

    public function winnerLabel(): string
    {
        return self::WINNERS[$this->winner] ?? 'Diakhiri admin';
    }

    /** ID dua pemain yang dipasangkan Cupid (kosong bila belum). */
    public function loverIds(): array
    {
        return GameAction::where('room_id', $this->id)
            ->where('action_type', 'cupid_link')
            ->pluck('target_player_id')->map(fn ($id) => (int) $id)->all();
    }

    /** Hunter yang sudah tewas tetapi belum menembak. */
    public function pendingHunters(): Collection
    {
        $shot = GameAction::where('room_id', $this->id)->where('action_type', 'hunter_shot')->pluck('actor_player_id');

        return $this->assignments()->with(['player', 'role'])->get()
            ->filter(fn ($g) => $g->role->key === 'hunter' && !$g->player->is_alive && !$shot->contains($g->player_id))
            ->values();
    }

    /** Matikan pemain; pasangan Cupid ikut mati. Mengembalikan pemain yang benar-benar mati. */
    public function eliminate(array $ids): Collection
    {
        $lovers = $this->loverIds();
        $dead = collect();
        $queue = array_values($ids);

        while ($queue) {
            $id = (int) array_shift($queue);
            $p = $this->players()->with('assignment.role')->where('is_alive', true)->find($id);
            if (!$p) {
                continue;
            }
            $p->update(['is_alive' => false]);
            $dead->push($p);
            if (in_array($id, $lovers, true)) {
                $queue = array_merge($queue, array_diff($lovers, [$id]));
            }
        }

        return $dead;
    }

    public function checkWinner(): ?string
    {
        if ($this->pendingHunters()->isNotEmpty()) {
            return null; // tembakan Hunter bisa mengubah hasil
        }

        $alive = $this->assignments()->with(['role', 'player'])->get()->filter(fn ($g) => $g->player->is_alive);
        $keys = $alive->pluck('role.key');
        $wolves = $keys->filter(fn ($k) => in_array($k, ['werewolf', 'alpha_werewolf'], true))->count();
        $killers = $keys->filter(fn ($k) => $k === 'serial_killer')->count();
        $n = $alive->count();
        $lovers = $this->loverIds();

        $winner = match (true) {
            $n === 2 && count($lovers) === 2 && $alive->pluck('player_id')->diff($lovers)->isEmpty() => 'lovers',
            $killers > 0 && $n <= 2 => 'serial_killer',
            $wolves === 0 && $killers === 0 => 'village',
            $wolves > 0 && $wolves >= $n - $wolves => 'werewolf',
            default => null,
        };

        if ($winner) {
            $this->finish($winner);
        }

        return $winner;
    }

    public function finish(?string $winner): void
    {
        $this->update([
            'status' => 'finished',
            'winner' => $winner,
            'voting_open' => false,
            'pending_elimination_id' => null,
        ]);

        $this->timer->update([
            'phase_name' => 'finished',
            'status' => 'idle',
            'started_at' => null,
            'ends_at' => null,
            'remaining_seconds' => 0,
        ]);

        $this->log(
            'finished',
            $winner
                ? 'Permainan selesai. Pemenang: ' . self::WINNERS[$winner] . '.'
                : 'Permainan diakhiri admin.'
        );
    }
}
