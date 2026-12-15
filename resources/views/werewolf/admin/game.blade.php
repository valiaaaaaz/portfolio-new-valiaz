@extends('werewolf.layout')
@section('title', 'Game ' . $room->name)
@section('content')
@include('werewolf.admin._nav')
<main class="max-w-5xl mx-auto p-4 space-y-4">
    @include('werewolf.admin._flash')
    <div class="py-3"><p class="eyebrow mb-2">Moderator console</p><h1 class="text-3xl font-bold text-white">Kendali permainan</h1><p class="text-slate-400 mt-2">Atur fase, pantau desa, dan jalankan setiap malam.</p></div>

    <div id="live">@include('werewolf.admin.game._live')</div>

    @if($room->status === 'started')
        <div class="grid gap-4 md:grid-cols-2">
            {{-- Fase & durasi --}}
            <form method="POST" action="{{ route('werewolf.admin.phase', $room->code) }}" class="card space-y-3">
                @csrf
                <div class="font-semibold">Fase & Durasi</div>
                <div class="grid grid-cols-3 gap-2">
                    <div class="col-span-3">
                        <label class="label">Fase</label>
                        <select name="phase" class="input">
                            @foreach($phases as $k => $v)
                                <option value="{{ $k }}" @selected($timer->phase_name === $k)>{{ $v }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-span-1"><label class="label">Menit</label><input type="number" name="minutes" min="0" max="180" value="{{ intdiv($timer->duration_seconds, 60) }}" class="input"></div>
                    <div class="col-span-1"><label class="label">Detik</label><input type="number" name="seconds" min="0" max="59" value="{{ $timer->duration_seconds % 60 }}" class="input"></div>
                    <div class="col-span-1 flex items-end"><button class="btn btn-primary w-full">Terapkan</button></div>
                </div>
                <p class="text-xs text-slate-500">Memilih Voting membuka voting. Memilih Night kembali menambah nomor malam.</p>
            </form>

            {{-- Timer --}}
            <form method="POST" action="{{ route('werewolf.admin.timer', $room->code) }}" class="card space-y-3">
                @csrf
                <div class="font-semibold">Timer</div>
                <div class="grid grid-cols-2 gap-2">
                    <button name="do" value="start" class="btn btn-primary">Start</button>
                    <button name="do" value="pause" class="btn btn-ghost">Pause</button>
                    <button name="do" value="resume" class="btn btn-ghost">Resume</button>
                    <button name="do" value="reset" class="btn btn-ghost">Reset</button>
                </div>
            </form>

            {{-- Malam --}}
            <form method="POST" action="{{ route('werewolf.admin.night', $room->code) }}" class="card space-y-3">
                @csrf
                <div class="font-semibold">Panel Malam (Night {{ $room->night_no }})</div>
                <div>
                    <label class="label">Target pembunuhan Werewolf</label>
                    <select name="kill" class="input">
                        <option value="">— tidak ada —</option>
                        @foreach($alive as $g)<option value="{{ $g->player_id }}">{{ $g->player->name }} ({{ $g->role->name }})</option>@endforeach
                    </select>
                </div>
                <div>
                    <label class="label">Target perlindungan Doctor</label>
                    <select name="protect" class="input">
                        <option value="">— tidak ada —</option>
                        @foreach($alive as $g)<option value="{{ $g->player_id }}">{{ $g->player->name }} ({{ $g->role->name }})</option>@endforeach
                    </select>
                </div>
                <label class="flex gap-2 items-center"><input type="checkbox" name="announce_name" value="1" checked> Umumkan nama korban</label>
                <label class="flex gap-2 items-center"><input type="checkbox" name="reveal_role" value="1"> Buka role korban</label>
                <button class="btn btn-primary w-full">Konfirmasi Hasil Malam</button>
            </form>

            {{-- Seer --}}
            @php $seers = $alive->filter(fn ($g) => $g->role->key === 'seer'); @endphp
            @if($seers->isNotEmpty())
                <form method="POST" action="{{ route('werewolf.admin.seer', $room->code) }}" class="card space-y-3">
                    @csrf
                    <div class="font-semibold">Pemeriksaan Seer</div>
                    <div>
                        <label class="label">Seer</label>
                        <select name="seer" class="input">@foreach($seers as $g)<option value="{{ $g->player_id }}">{{ $g->player->name }}</option>@endforeach</select>
                    </div>
                    <div>
                        <label class="label">Target diperiksa</label>
                        <select name="target" class="input">@foreach($alive as $g)<option value="{{ $g->player_id }}">{{ $g->player->name }}</option>@endforeach</select>
                    </div>
                    <button class="btn btn-ghost w-full">Catat & Kirim ke Seer</button>
                    @foreach($seerLog as $s)
                        <div class="text-xs text-slate-400">Malam {{ $s->night_no }}: {{ $s->actor->name }} → {{ $s->target->name }} = {{ $s->result }}</div>
                    @endforeach
                </form>
            @endif

            {{-- Voting --}}
            <div class="card space-y-3">
                <div class="font-semibold">Voting</div>
                <form method="POST" action="{{ route('werewolf.admin.vote.close', $room->code) }}">
                    @csrf
                    <button class="btn btn-ghost w-full">Tutup Voting & Hitung Suara</button>
                </form>
                <form method="POST" action="{{ route('werewolf.admin.vote.confirm', $room->code) }}" class="space-y-2">
                    @csrf
                    <label class="flex gap-2 items-center"><input type="checkbox" name="reveal_role" value="1"> Buka role yang dieliminasi</label>
                    <button class="btn btn-primary w-full">Konfirmasi Eliminasi</button>
                </form>
            </div>

            {{-- Akhiri --}}
            <form method="POST" action="{{ route('werewolf.admin.end', $room->code) }}" class="card"
                  onsubmit="return confirm('Akhiri permainan sekarang?')">
                @csrf
                <button class="btn btn-ghost w-full text-red-300">Akhiri Permainan</button>
            </form>
        </div>
    @elseif(!$room->show_results)
        <form method="POST" action="{{ route('werewolf.admin.reveal', $room->code) }}">
            @csrf
            <button class="btn btn-primary w-full">Tampilkan Hasil Akhir ke Semua Pemain</button>
        </form>
    @endif
</main>
@endsection

@push('scripts')
<script>livePoll("{{ route('werewolf.admin.live', $room->code) }}", 'live');</script>
@endpush
