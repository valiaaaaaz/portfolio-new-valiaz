@extends('werewolf.layout')
@section('title', 'Lobby ' . $room->name)
@section('content')
@include('werewolf.admin._nav')
<main class="max-w-5xl mx-auto p-4 space-y-4">
    @include('werewolf.admin._flash')
    <div class="py-3"><p class="eyebrow mb-2">Ruang tunggu</p><h1 class="text-3xl font-bold text-white">Kumpulkan warga</h1><p class="text-slate-400 mt-2">Bagikan kode atau tautan undangan kepada pemain.</p></div>
    <div class="card text-center space-y-3">
        <div class="text-sm text-slate-400">Kode room</div>
        <div class="font-display text-5xl sm:text-6xl font-black tracking-[0.3em] text-amber-200">{{ $room->code }}</div>
        <div class="flex gap-2 justify-center flex-wrap">
            <input readonly value="{{ route('werewolf.join', $room->share_token) }}" onclick="this.select()" class="input max-w-md text-sm">
            <button type="button" class="btn btn-ghost" data-t="{{ route('werewolf.join', $room->share_token) }}"
                    onclick="navigator.clipboard.writeText(this.dataset.t);this.textContent='Tersalin ✓'">Salin link</button>
        </div>
    </div>
    <div class="card">
        <div id="players">@include('werewolf.admin._players')</div>
    </div>
    <a href="{{ route('werewolf.admin.roles', $room->code) }}" class="btn btn-primary w-full">Lanjut: atur & acak role</a>
</main>
@endsection

@push('scripts')
<script>livePoll("{{ route('werewolf.admin.players', $room->code) }}", 'players');</script>
@endpush
