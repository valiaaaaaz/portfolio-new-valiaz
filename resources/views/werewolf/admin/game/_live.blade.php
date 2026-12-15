<div class="space-y-4">
    <div class="card text-center">
        <div class="text-sm uppercase tracking-widest text-slate-400">{{ $timer->label() }}@if($timer->phase_name === 'night') {{ $room->night_no }}@endif</div>
        @include('werewolf._timer', ['size' => 'text-7xl'])
        <div data-timeup class="{{ $over ? '' : 'hidden' }} mt-2 inline-block px-3 py-1 rounded-full bg-amber-500 text-black font-bold animate-pulse">⏰ WAKTU HABIS</div>
        <div class="text-xs text-slate-500 mt-1">Timer: {{ $timer->status }}</div>
    </div>

    @if($room->status === 'finished')
        <div class="card text-center border-red-700">
            <div class="text-sm text-slate-400">Permainan selesai</div>
            <div class="text-3xl font-extrabold">
                Pemenang: {{ $room->winner === 'village' ? 'Village' : ($room->winner === 'werewolf' ? 'Werewolf' : '— (diakhiri admin)') }}
            </div>
            <div class="text-xs text-slate-500 mt-1">Hasil akhir {{ $room->show_results ? 'sudah' : 'belum' }} ditampilkan ke pemain.</div>
        </div>
    @endif

    @if($room->announcement)
        <div class="card text-amber-200">📢 Pengumuman ke pemain: {{ $room->announcement }}</div>
    @endif

    @if($room->voting_round > 0)
        <div class="card space-y-2">
            <div class="font-semibold">Suara ronde {{ $room->voting_round }}{{ $room->is_revote ? ' (revote)' : '' }} — {{ $room->voting_open ? 'dibuka' : 'ditutup' }}</div>
            @forelse($tally as $t)
                <div class="flex justify-between"><span>{{ $t['name'] }}</span><b>{{ $t['count'] }} suara</b></div>
            @empty
                <div class="text-slate-500">Belum ada suara.</div>
            @endforelse
            @if($votes->isNotEmpty())
                <div class="text-sm text-slate-400 pt-2 border-t border-slate-800">
                    @foreach($votes as $v){{ $v->voter->name }} → {{ $v->target->name }}@if(!$loop->last) · @endif @endforeach
                </div>
            @endif
            @if($pending)
                <div class="text-emerald-300">Kandidat eliminasi: <b>{{ $pending->name }}</b> — tekan "Konfirmasi Eliminasi".</div>
            @endif
        </div>
    @endif

    <div class="card">
        <div class="font-semibold mb-2">Pemain ({{ $alive->count() }} hidup / {{ $gp->count() }})</div>
        @foreach($gp as $g)
            <div class="flex justify-between py-1 border-b border-slate-800 last:border-0 {{ $g->player->is_alive ? '' : 'text-slate-500 line-through' }}">
                <span>{{ $g->player->is_alive ? '🟢' : '💀' }} {{ $g->player->name }}</span>
                <b>{{ $g->role->name }}</b>
            </div>
        @endforeach
    </div>

    <div class="card">
        <div class="font-semibold mb-2">Riwayat</div>
        @foreach($events as $e)
            <div class="text-sm text-slate-400"><span class="text-slate-600">{{ $e->created_at->format('H:i:s') }}</span> {{ $e->description }}</div>
        @endforeach
    </div>
</div>
