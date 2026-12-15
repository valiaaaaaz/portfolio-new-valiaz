<div id="timer" class="{{ $size ?? 'text-7xl' }} font-black tabular-nums"
data-status="{{ $timer->status }}"
data-ends="{{ $timer->ends_at ? $timer->ends_at->timestamp * 1000 : 0 }}"
data-now="{{ (int) (microtime(true) * 1000) }}"
data-remaining="{{ $timer->remaining_seconds }}">{{ sprintf('%02d:%02d', intdiv($timer->remaining(), 60), $timer->remaining() % 60) }}</div>
