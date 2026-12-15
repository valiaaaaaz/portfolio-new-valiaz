<?php

namespace App\Models\Werewolf;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class Room extends Model
{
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

    public function checkWinner(): ?string
    {
        $alive = $this->assignments()
            ->with(['role', 'player'])
            ->get()
            ->filter(fn ($g) => $g->player->is_alive);

        $wolves = $alive->filter(fn ($g) =>
            in_array($g->role->key, ['werewolf', 'alpha_werewolf'], true)
        )->count();

        $winner = $wolves === 0
            ? 'village'
            : ($wolves >= $alive->count() - $wolves ? 'werewolf' : null);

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
                ? 'Permainan selesai. Pemenang: ' . ($winner === 'village' ? 'Village' : 'Werewolf') . '.'
                : 'Permainan diakhiri admin.'
        );
    }
}
