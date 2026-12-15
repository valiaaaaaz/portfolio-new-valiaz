@extends('werewolf.layout')
@section('title', 'Role ' . $room->name)
@section('content')
@include('werewolf.admin._nav')
@php $locked = $room->status !== 'waiting'; @endphp

<main class="max-w-7xl mx-auto p-4 sm:p-6 space-y-5">
    @include('werewolf.admin._flash')

    <header class="mb-2">
        <p class="eyebrow mb-2">Persiapan permainan</p>
        <h1 class="text-3xl sm:text-4xl font-bold text-white">Komposisi Role</h1>
        <p class="text-slate-400 mt-2 max-w-2xl">Atur komposisi sendiri atau minta sistem menyeimbangkan role berdasarkan jumlah pemain yang sudah bergabung.</p>
    </header>

    <form method="POST" action="{{ route('werewolf.admin.roles.save', $room->code) }}">
        @csrf
        <div class="grid grid-cols-1 lg:grid-cols-[280px_minmax(0,1fr)] gap-5 items-start">
            {{-- Sidebar role: ringkasan dan kontrol jumlah --}}
            <aside class="card lg:sticky lg:top-5 p-4">
                <div class="flex items-center justify-between mb-3">
                    <div>
                        <p class="eyebrow">Role tersedia</p>
                        <h2 class="text-xl font-semibold text-white mt-1">Daftar Role</h2>
                    </div>
                    <span class="text-xs text-slate-500">{{ $roles->count() }} jenis</span>
                </div>

                <div class="flex items-center justify-between rounded-xl bg-white/[.04] border border-white/[.06] px-3 py-3 mb-3">
                    <div>
                        <p class="text-xs text-slate-400">Total pemain</p>
                        <p class="text-sm text-slate-500">Terdaftar: {{ $count }}</p>
                    </div>
                    <div class="text-right">
                        <span id="total" class="text-2xl font-bold text-amber-300 tabular-nums">0</span>
                        <p class="text-[10px] uppercase tracking-wider text-slate-500">Role dipilih</p>
                    </div>
                </div>

                <div class="space-y-2 max-h-[58vh] overflow-y-auto pr-1">
                    @foreach($roles as $r)
                        <div class="rounded-xl border border-white/[.07] bg-[#0d1016]/80 p-3">
                            <div class="flex items-center justify-between gap-2">
                                <div class="min-w-0">
                                    <p class="text-sm font-semibold text-slate-100 truncate">{{ $r->name }}</p>
                                    <p class="text-[11px] text-slate-500">Jumlah dalam permainan</p>
                                </div>
                                <div class="flex items-center gap-1.5 shrink-0">
                                    <button type="button" data-step="-1" data-target="qty-{{ $r->id }}" @disabled($locked)
                                        class="h-8 w-8 rounded-lg border border-white/10 bg-white/[.05] text-slate-300 hover:bg-white/10 disabled:opacity-30" aria-label="Kurangi {{ $r->name }}">−</button>
                                    <input id="qty-{{ $r->id }}" type="number" min="0" max="100"
                                        name="roles[{{ $r->id }}][quantity]" value="{{ $qty[$r->id] ?? 0 }}"
                                        data-qty @disabled($locked)
                                        class="w-11 bg-transparent text-center text-base font-bold text-amber-200 tabular-nums focus:outline-none"
                                        aria-label="Jumlah {{ $r->name }}">
                                    <button type="button" data-step="1" data-target="qty-{{ $r->id }}" @disabled($locked)
                                        class="h-8 w-8 rounded-lg border border-white/10 bg-white/[.05] text-slate-300 hover:bg-white/10 disabled:opacity-30" aria-label="Tambah {{ $r->name }}">+</button>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
                @if($locked)
                    <p class="text-xs text-slate-500 mt-3">Komposisi terkunci karena permainan sudah dimulai.</p>
                @else
                    <p class="text-[11px] text-slate-500 mt-3">Gunakan tombol + dan − untuk mengatur jumlah tiap role.</p>
                @endif
            </aside>

            {{-- Detail role --}}
            <section class="space-y-3">
                <div class="flex items-end justify-between gap-3 px-1">
                    <div>
                        <p class="eyebrow">Pengaturan karakter</p>
                        <h2 class="text-xl font-semibold text-white mt-1">Detail Role</h2>
                    </div>
                    <span class="text-xs text-slate-500">Nama · Deskripsi · Tugas</span>
                </div>

                @foreach($roles as $r)
                    <article class="card p-4 sm:p-5">
                        <div class="flex items-center gap-3 mb-4">
                            <div class="h-10 w-10 rounded-xl bg-amber-400/10 border border-amber-300/15 flex items-center justify-center text-amber-300 text-lg">✦</div>
                            <div class="min-w-0 flex-1">
                                <p class="text-xs uppercase tracking-[.15em] text-slate-500">Role #{{ $loop->iteration }}</p>
                                <h3 class="text-lg font-semibold text-white">{{ $r->name }}</h3>
                            </div>
                            <span class="text-xs rounded-full border border-white/10 px-2.5 py-1 text-slate-400">
                                <span data-count-for="qty-{{ $r->id }}">{{ $qty[$r->id] ?? 0 }}</span> dipilih
                            </span>
                        </div>
                        <div class="grid sm:grid-cols-2 gap-3">
                            <div>
                                <label class="label" for="name-{{ $r->id }}">Nama role</label>
                                <input id="name-{{ $r->id }}" class="input" name="roles[{{ $r->id }}][name]"
                                    value="{{ $r->name }}" required maxlength="40" @disabled($locked)>
                            </div>
                            <div>
                                <label class="label" for="description-{{ $r->id }}">Deskripsi</label>
                                <textarea id="description-{{ $r->id }}" rows="2" class="input"
                                    name="roles[{{ $r->id }}][description]" @disabled($locked)>{{ $r->description }}</textarea>
                            </div>
                            <div class="sm:col-span-2">
                                <label class="label" for="task-{{ $r->id }}">Tugas / kemampuan</label>
                                <textarea id="task-{{ $r->id }}" rows="2" class="input"
                                    name="roles[{{ $r->id }}][task_description]" @disabled($locked)>{{ $r->task_description }}</textarea>
                            </div>
                        </div>
                    </article>
                @endforeach

                @unless($locked)
                    <div class="grid sm:grid-cols-3 gap-2 pt-1">
                        <button name="action" value="auto" class="btn btn-ghost">⚖ Auto Seimbangkan</button>
                        <button name="action" value="save" class="btn btn-ghost">Simpan Manual</button>
                        <button name="action" value="shuffle" class="btn btn-primary">Simpan & Acak Role</button>
                    </div>
                    <p class="text-xs text-slate-500">Auto Seimbangkan hanya mengisi rekomendasi jumlah role. Kamu masih bisa mengubah angka sebelum menekan Simpan & Acak Role.</p>
                @else
                    <p class="text-slate-500 text-sm">Role terkunci karena permainan sudah dimulai.</p>
                @endunless
            </section>
        </div>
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
    @endif
</main>
@endsection

@push('scripts')
<script>
(() => {
    const quantities = [...document.querySelectorAll('[data-qty]')];
    const total = document.getElementById('total');

    const update = () => {
        const sum = quantities.reduce((value, input) => value + Math.max(0, Number(input.value) || 0), 0);
        if (total) total.textContent = sum;
        quantities.forEach(input => {
            document.querySelectorAll(`[data-count-for="${input.id}"]`).forEach(label => {
                label.textContent = Math.max(0, Number(input.value) || 0);
            });
        });
    };

    quantities.forEach(input => input.addEventListener('input', update));

    document.querySelectorAll('[data-step]').forEach(button => {
        button.addEventListener('click', () => {
            const input = document.getElementById(button.dataset.target);
            if (!input || input.disabled) return;
            const current = Math.max(0, Number(input.value) || 0);
            const step = Number(button.dataset.step);
            input.value = Math.min(100, Math.max(0, current + step));
            input.dispatchEvent(new Event('input', { bubbles: true }));
        });
    });

    update();
})();
</script>
@endpush
