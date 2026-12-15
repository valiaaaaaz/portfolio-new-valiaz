<?php

namespace App\Models\Werewolf;

use Illuminate\Database\Eloquent\Model;

class GameTimer extends Model
{
    public const LABELS = ['lobby' => 'Lobby', 'night' => 'Night', 'day' => 'Day / Discussion', 'voting' => 'Voting', 'finished' => 'Finished'];

    protected $guarded = [];
    protected $casts = ['started_at' => 'datetime', 'ends_at' => 'datetime'];

    public function label(): string
    {
        return self::LABELS[$this->phase_name] ?? $this->phase_name;
    }

    public function remaining(): int
    {
        return $this->status === 'running'
            ? max(0, $this->ends_at->timestamp - now()->timestamp)
            : (int) $this->remaining_seconds;
    }

    public function setPhase(string $phase, int $seconds): void
    {
        $this->update(['phase_name' => $phase, 'duration_seconds' => $seconds, 'remaining_seconds' => $seconds,
            'status' => 'idle', 'started_at' => null, 'ends_at' => null]);
    }

    public function run(): bool
    {
        if ($this->status === 'running' || $this->remaining_seconds <= 0) {
            return false;
        }
        $this->update(['status' => 'running', 'started_at' => now(), 'ends_at' => now()->addSeconds($this->remaining_seconds)]);
        return true;
    }

    public function pause(): void
    {
        if ($this->status === 'running') {
            $this->update(['remaining_seconds' => $this->remaining(), 'status' => 'paused', 'ends_at' => null]);
        }
    }

    public function reset(): void
    {
        $this->update(['status' => 'idle', 'remaining_seconds' => $this->duration_seconds, 'started_at' => null, 'ends_at' => null]);
    }
}
