@extends('werewolf.layout')
@section('title', 'Lobby ' . $room->name)
@section('content')
@include('werewolf.admin._nav')
@php $locked = $room->status !== 'waiting'; @endphp
<main class="max-w-5xl mx-auto p-4 space-y-4">
    @include('werewolf.admin._flash')
    <div class="py-3"><p class="eyebrow mb-2">Ruang tunggu</p><h1 class="text-3xl font-bold text-white">Kumpulkan warga</h1><p class="text-slate-400 mt-2">Bagikan kode atau tautan undangan kepada pemain.</p></div>
    <div class="card flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <p class="eyebrow">Mode layar besar</p>
            <h2 class="text-xl font-semibold text-white mt-1">Werewolf Projector</h2>
            <p class="text-sm text-slate-400 mt-1">Buka layar sinematik di tab baru, lalu tekan F11 dan extend ke proyektor.</p>
        </div>
        <a href="{{ route('werewolf.admin.projector', $room->code) }}" target="_blank" rel="noopener"
           class="btn btn-primary shrink-0">▣ Buka layar proyektor ↗</a>
    </div>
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

    {{-- Pengaturan jumlah role --}}
    <form method="POST" action="{{ route('werewolf.admin.roles.save', $room->code) }}" class="card space-y-4">
        @csrf
        <div class="flex items-start justify-between gap-3">
            <div>
                <p class="eyebrow">Persiapan permainan</p>
                <h2 class="text-xl font-semibold text-white mt-1">Komposisi Role</h2>
                <p class="text-sm text-slate-400 mt-1 max-w-xl">Atur jumlah tiap role atau minta sistem menyeimbangkan sesuai jumlah pemain. Nama dan deskripsi role diubah di <a href="{{ route('werewolf.admin.role-catalog') }}" class="text-amber-300 underline">Dashboard → Roles</a>.</p>
            </div>
            <div class="text-right shrink-0">
                <div class="tabular-nums"><span id="total" class="text-2xl font-bold text-amber-300">0</span><span class="text-slate-500"> / </span><span data-player-count class="text-2xl font-bold text-slate-200">{{ $count }}</span></div>
                <p class="text-[10px] uppercase tracking-wider text-slate-500">Role dipilih / pemain</p>
            </div>
        </div>

        <p id="stale" class="hidden text-sm text-amber-400">Jumlah pemain berubah. <a href="" class="underline">Muat ulang halaman</a> setelah selesai mengatur agar data terbaru tampil.</p>

        <div class="grid sm:grid-cols-2 gap-2">
            @foreach($roles as $r)
                <div class="rounded-xl border border-white/[.07] bg-[#0d1016]/80 p-3 flex items-center justify-between gap-2">
                    <div class="min-w-0">
                        <p class="text-sm font-semibold text-slate-100 truncate">{{ $r->name }}</p>
                        <p class="text-[11px] text-slate-500 truncate">{{ $r->description }}</p>
                    </div>
                    <div class="flex items-center gap-1.5 shrink-0">
                        <button type="button" data-step="-1" data-target="qty-{{ $r->id }}" @disabled($locked)
                            class="h-8 w-8 rounded-lg border border-white/10 bg-white/[.05] text-slate-300 hover:bg-white/10 disabled:opacity-30" aria-label="Kurangi {{ $r->name }}">−</button>
                        <input id="qty-{{ $r->id }}" type="number" min="0" max="100"
                            name="roles[{{ $r->id }}][quantity]" value="{{ $qty[$r->id] ?? 0 }}" data-qty @disabled($locked)
                            class="w-11 bg-transparent text-center text-base font-bold text-amber-200 tabular-nums focus:outline-none"
                            aria-label="Jumlah {{ $r->name }}">
                        <button type="button" data-step="1" data-target="qty-{{ $r->id }}" @disabled($locked)
                            class="h-8 w-8 rounded-lg border border-white/10 bg-white/[.05] text-slate-300 hover:bg-white/10 disabled:opacity-30" aria-label="Tambah {{ $r->name }}">+</button>
                    </div>
                </div>
            @endforeach
        </div>

        @unless($locked)
            <div class="grid sm:grid-cols-3 gap-2">
                <button name="action" value="auto" class="btn btn-ghost">⚖ Auto Seimbangkan</button>
                <button name="action" value="save" class="btn btn-ghost">Simpan Manual</button>
                <button name="action" value="shuffle" class="btn btn-primary">Simpan & Acak Role</button>
            </div>
            <p class="text-xs text-slate-500">Auto Seimbangkan hanya mengisi rekomendasi jumlah role. Kamu masih bisa mengubah angka sebelum menekan Simpan & Acak Role.</p>
        @else
            <p class="text-slate-500 text-sm">Komposisi terkunci karena permainan sudah dimulai.</p>
        @endunless
    </form>

    @if($assigned->isNotEmpty())
        <section class="card">
            <div class="font-semibold mb-2">Hasil pembagian <span class="text-xs text-slate-500 font-normal">(hanya admin yang melihat)</span></div>
            @foreach($assigned as $g)
                <div class="flex justify-between py-2 border-b border-slate-800 last:border-0">
                    <span>{{ $g->player->name }}</span><b>{{ $g->role->name }}</b>
                </div>
            @endforeach
        </section>
    @endif

    @if(!$locked && $count > 0)
        @if($assigned->count() === $count)
            <form method="POST" action="{{ route('werewolf.admin.start', $room->code) }}">
                @csrf
                <button class="btn btn-primary w-full text-lg">▶ Mulai Permainan</button>
            </form>
        @else
            <p class="text-amber-400 text-sm">Belum ada pembagian role yang cocok dengan jumlah pemain saat ini. Acak ulang dulu.</p>
        @endif
    @elseif($locked)
        <a href="{{ route('werewolf.admin.game-master', $room->code) }}" class="btn btn-primary w-full">Buka Game Master</a>
    @endif
</main>
@endsection

@push('scripts')
<script>
livePoll("{{ route('werewolf.admin.players', $room->code) }}", 'players', j => {
    document.querySelectorAll('[data-player-count]').forEach(e => e.textContent = j.count);
    document.getElementById('stale').classList.toggle('hidden', j.count === {{ $count }});
});

(() => {
    const quantities = [...document.querySelectorAll('[data-qty]')];
    const total = document.getElementById('total');
    const update = () => {
        total.textContent = quantities.reduce((sum, input) => sum + Math.max(0, Number(input.value) || 0), 0);
    };

    quantities.forEach(input => input.addEventListener('input', update));

    document.querySelectorAll('[data-step]').forEach(button => {
        button.addEventListener('click', () => {
            const input = document.getElementById(button.dataset.target);
            if (!input || input.disabled) return;
            const current = Math.max(0, Number(input.value) || 0);
            input.value = Math.min(100, Math.max(0, current + Number(button.dataset.step)));
            input.dispatchEvent(new Event('input', { bubbles: true }));
        });
    });

    update();
})();
</script>
@endpush
