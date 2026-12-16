@extends('werewolf.layout')
@section('title', 'Dashboard Werewolf')
@section('content')
@include('werewolf.admin._sidebar')
<div class="lg:pl-64">
    <main class="max-w-5xl mx-auto p-4 sm:p-6 space-y-4">
        @include('werewolf.admin._flash')
        <div class="py-3">
            <p class="eyebrow mb-2">Moderator control room</p>
            <h1 class="text-3xl sm:text-4xl font-bold text-white">Ruang permainan</h1>
            <p class="text-slate-400 mt-2">Bangun desa, undang pemain, lalu mulai permainan.</p>
        </div>
        <form method="POST" action="{{ route('werewolf.admin.rooms.store') }}" class="card flex gap-2 flex-wrap">
            @csrf
            <input name="name" required maxlength="60" placeholder="Contoh: Desa Ravenwood" class="input flex-1 min-w-48">
            <button class="btn btn-primary">Buat Room</button>
        </form>
        <div class="grid gap-3 sm:grid-cols-2">
            @forelse($rooms as $r)
                <div class="card space-y-2">
                    <div class="flex justify-between items-center">
                        <b>{{ $r->name }}</b>
                        <span class="text-xs px-2 py-0.5 rounded bg-slate-800">{{ strtoupper($r->status) }}</span>
                    </div>
                    <div class="text-sm text-slate-400">Kode: <b class="tracking-widest text-slate-200">{{ $r->code }}</b> · {{ $r->players_count }} pemain</div>
                    <div class="flex gap-2">
                        <button type="button" class="btn btn-ghost !py-1.5 text-sm"
                                data-t="{{ route('werewolf.join', $r->share_token) }}"
                                onclick="navigator.clipboard.writeText(this.dataset.t);this.textContent='Tersalin ✓'">Salin share link</button>
                        <a href="{{ route('werewolf.admin.lobby', $r->code) }}" class="btn btn-primary !py-1.5 text-sm">Buka</a>
                    </div>
                </div>
            @empty
                <p class="text-slate-500">Belum ada room.</p>
            @endforelse
        </div>
    </main>
</div>
@endsection
