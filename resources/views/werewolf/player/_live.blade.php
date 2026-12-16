<div class="space-y-4">
    <div class="flex items-center justify-between">
        <div>
            <div class="text-xs text-slate-400">Pemain</div>
            <div class="text-xl font-bold">{{ $p->name }}</div>
        </div>
        @if($room->status !== 'waiting')
            <span class="px-3 py-1 rounded-full text-sm {{ $p->is_alive ? 'bg-emerald-900/60 text-emerald-300' : 'bg-red-900/60 text-red-300' }}">
                {{ $p->is_alive ? 'Hidup' : 'Mati' }}
            </span>
        @endif
    </div>

    @if($room->status === 'waiting')
        <div class="card text-center">
            <div class="text-4xl">⏳</div>
            <p class="mt-2">Menunggu admin memulai permainan…</p>
            <p class="text-sm text-slate-400">{{ $room->name }} · {{ $room->code }}</p>
        </div>
        <div class="card">
            <div class="text-sm text-slate-400 mb-2">{{ $players->count() }} pemain bergabung</div>
            <div class="flex flex-wrap gap-2">
                @foreach($players as $x)<span class="px-3 py-1 rounded-full bg-slate-800 text-sm">{{ $x->name }}</span>@endforeach
            </div>
        </div>
    @else
        @php
            $info = ['night' => 'Malam tiba. Tutup mata dan ikuti arahan moderator.', 'day' => 'Saatnya berdiskusi secara langsung.',
                     'voting' => 'Saatnya voting.', 'finished' => 'Permainan selesai.'][$timer->phase_name] ?? '';
        @endphp
        <div class="card text-center">
            <div class="text-sm uppercase tracking-widest text-slate-400">{{ $timer->label() }}@if($timer->phase_name === 'night') {{ $room->night_no }}@endif</div>
            @include('werewolf._timer', ['size' => 'text-7xl'])
            <p class="text-slate-400 mt-2">{{ $info }}</p>
        </div>

        @if($room->announcement)
            <div class="card border-amber-700/60 text-amber-200">📢 {{ $room->announcement }}</div>
        @endif

        @if($role)
            <div class="card">
                <div class="flex items-center justify-between">
                    <div class="text-xs text-slate-400">Role kamu</div>
                    <button type="button" data-toggle-role class="btn btn-ghost text-sm !py-1.5">Tampilkan role</button>
                </div>
                <div data-role-body class="hidden mt-3 space-y-2">
                    <div class="text-3xl font-extrabold text-red-400">{{ $role->name }}</div>
                    <p>{{ $role->description }}</p>
                    <p><b>Tugas:</b> {{ $role->task_description }}</p>
                    <p class="text-sm text-slate-400"><b>Petunjuk:</b> {{ $role->hint() }}</p>
                </div>
            </div>
        @endif

        @if($lover)
            <div class="card">💘 Pasanganmu: <b>{{ $lover->name }}</b>. Jika salah satu tewas, yang lain ikut tewas.</div>
        @endif

        @if($seer->isNotEmpty())
            <div class="card">
                <div class="font-semibold mb-2">Hasil pemeriksaanmu</div>
                @foreach($seer as $s)
                    <div class="text-sm">{{ $s->target->name }} → <b>{{ $s->result }}</b></div>
                @endforeach
            </div>
        @endif

        @if($timer->phase_name === 'voting')
            <div class="card space-y-3">
                <div class="font-semibold">Voting{{ $room->is_revote ? ' (revote)' : '' }} — {{ $room->voting_open ? 'dibuka' : 'ditutup' }}</div>
                @if($room->voting_open && $p->is_alive)
                    <div class="grid gap-2">
                        @foreach($candidates as $c)
                            <button type="button" data-vote="{{ $c->id }}" class="btn {{ $myVote === $c->id ? 'btn-primary' : 'btn-ghost' }}">{{ $c->name }}</button>
                        @endforeach
                    </div>
                @elseif($room->voting_open)
                    <p class="text-sm text-slate-400">Pemain mati tidak dapat voting.</p>
                @endif
                <div class="text-sm">
                    <div class="text-slate-400 mb-1">Siapa memilih siapa:</div>
                    @forelse($votes as $v)
                        <div>{{ $v->voter->name }} → <b>{{ $v->target->name }}</b></div>
                    @empty
                        <div class="text-slate-500">Belum ada suara.</div>
                    @endforelse
                </div>
            </div>
        @endif

        @if($room->status === 'finished')
            @if($room->show_results)
                <div class="card text-center">
                    <div class="text-sm text-slate-400">Pemenang</div>
                    <div class="text-3xl font-extrabold">{{ $room->winnerLabel() }}</div>
                </div>
                <div class="card">
                    @foreach($all as $g)
                        <div class="flex justify-between py-1 {{ $g->player->is_alive ? '' : 'text-slate-500 line-through' }}">
                            <span>{{ $g->player->name }}</span><b>{{ $g->role->name }}</b>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="card text-center text-slate-400">Permainan selesai. Menunggu admin menampilkan hasil akhir…</div>
            @endif
        @endif
    @endif
</div>
