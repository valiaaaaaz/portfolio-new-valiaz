@php
    // Warna role berdasarkan tim, agar moderator bisa membaca daftar sekilas.
    $wolfKeys = ['werewolf', 'alpha_werewolf'];
    $neutralKeys = ['jester', 'cupid', 'serial_killer'];
    $roleColor = fn ($key) => in_array($key, $wolfKeys, true)
        ? 'text-red-300'
        : (in_array($key, $neutralKeys, true) ? 'text-fuchsia-300' : 'text-emerald-300');
@endphp

<style>
    /* Mobile: drawer yang menimpa halaman. Desktop: kolom di sisi kiri yang menyempit sampai 0. */
    #gm-players { position: fixed; top: 0; bottom: 0; left: 0; z-index: 40; width: 18rem; max-width: 85vw;
        transform: translateX(-100%); transition: transform .25s ease; }
    #gm-wrap[data-open="1"] #gm-players { transform: none; }
    #gm-backdrop { display: none; }
    #gm-wrap[data-open="1"] #gm-backdrop { display: block; }
    #gm-open { display: inline-flex; }
    #gm-wrap[data-open="1"] #gm-open { display: none; }

    @media (min-width: 1024px) {
        #gm-players { position: sticky; top: 4.75rem; bottom: auto; z-index: 10; transform: none;
            width: 16rem; max-width: none; max-height: calc(100vh - 5.75rem); flex-shrink: 0; overflow: hidden;
            transition: width .25s ease, opacity .2s ease, visibility 0s linear .25s; }
        #gm-wrap[data-open="0"] #gm-players { width: 0; opacity: 0; visibility: hidden; pointer-events: none; }
        #gm-wrap[data-open="1"] #gm-players { transition-delay: 0s; }
        #gm-backdrop, #gm-wrap[data-open="1"] #gm-backdrop { display: none; }
        #gm-players-inner { width: 16rem; }
    }
</style>

{{-- Tombol buka: tampil hanya saat sidebar tertutup --}}
<button type="button" id="gm-open" aria-controls="gm-players" aria-expanded="false"
        class="fixed left-0 top-24 z-30 items-center gap-1.5 rounded-r-xl border border-l-0 border-white/10 bg-[#151820]/95 px-3 py-2.5 text-sm font-semibold text-amber-200 shadow-lg shadow-black/30 backdrop-blur hover:bg-[#1c2029]">
    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c0-3.5 3-5.5 6.5-5.5s6.5 2 6.5 5.5"/><path d="M16 4.5a3.5 3.5 0 010 7M18 14.8c2.2.6 3.5 2.3 3.5 5.2"/></svg>
    Pemain
    <span class="text-slate-400 font-normal">{{ $alive->count() }}/{{ $assignments->count() }}</span>
    <span aria-hidden="true">›</span>
</button>

<div id="gm-backdrop" class="fixed inset-0 z-30 bg-black/60"></div>

<aside id="gm-players" aria-label="Daftar pemain dan role">
    <div id="gm-players-inner" class="h-full flex flex-col border-r border-white/10 bg-[#0e1117] lg:rounded-2xl lg:border lg:bg-[#151820]/95 lg:shadow-xl lg:shadow-black/20">
        <div class="shrink-0 flex items-center justify-between gap-2 px-4 py-3 border-b border-white/10">
            <div class="min-w-0">
                <p class="text-xs uppercase tracking-widest text-slate-400">Pemain &amp; Role</p>
                <p class="text-sm text-slate-200">{{ $alive->count() }} dari {{ $assignments->count() }} hidup</p>
            </div>
            <button type="button" id="gm-close" aria-label="Tutup daftar pemain" aria-controls="gm-players"
                    class="h-8 w-8 shrink-0 rounded-lg border border-white/10 bg-white/[.05] text-slate-300 hover:bg-white/[.1] hover:text-white">‹</button>
        </div>

        <ul class="flex-1 overflow-y-auto p-2 space-y-1">
            @foreach($assignments as $a)
                @php $isAlive = $a->player->is_alive; @endphp
                <li class="flex items-center gap-2.5 rounded-lg px-2.5 py-2 text-sm {{ $isAlive ? 'bg-white/[.04]' : 'bg-white/[.02]' }}">
                    <span class="h-2 w-2 shrink-0 rounded-full {{ $isAlive ? 'bg-emerald-400' : 'bg-slate-600' }}" aria-hidden="true"></span>
                    <div class="min-w-0 flex-1 {{ $isAlive ? '' : 'opacity-50' }}">
                        <p class="truncate font-medium {{ $isAlive ? 'text-slate-100' : 'text-slate-400 line-through' }}">{{ $a->player->name }}<span class="sr-only">{{ $isAlive ? ' (hidup)' : ' (mati)' }}</span></p>
                        <p class="truncate text-xs font-semibold {{ $roleColor($a->role->key) }}">{{ $a->role->name }}</p>
                    </div>
                </li>
            @endforeach
        </ul>

        <div class="shrink-0 border-t border-white/10 px-4 py-2 text-[11px] text-slate-500">Hanya untuk moderator. Jangan perlihatkan layar ini ke pemain.</div>
    </div>
</aside>

<script>
(() => {
    const wrap = document.getElementById('gm-wrap');
    const openBtn = document.getElementById('gm-open');
    const KEY = 'werewolf.gm.players.open';
    const desktop = () => window.matchMedia('(min-width: 1024px)').matches;
    const set = (open, save = true) => {
        wrap.dataset.open = open ? '1' : '0';
        openBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
        // Pilihan hanya diingat untuk desktop; di mobile drawer selalu tertutup saat halaman dimuat.
        if (save && desktop()) { try { localStorage.setItem(KEY, open ? '1' : '0'); } catch (e) {} }
    };
    let saved = null;
    try { saved = localStorage.getItem(KEY); } catch (e) {}
    set(desktop() && saved !== '0', false);

    openBtn.addEventListener('click', () => set(true));
    document.getElementById('gm-close').addEventListener('click', () => set(false));
    document.getElementById('gm-backdrop').addEventListener('click', () => set(false));
    document.addEventListener('keydown', e => { if (e.key === 'Escape' && !desktop() && wrap.dataset.open === '1') set(false); });
    // Saat ukuran layar berubah, sesuaikan: tutup drawer mobile, pulihkan pilihan desktop.
    window.matchMedia('(min-width: 1024px)').addEventListener('change', () => {
        let s = null; try { s = localStorage.getItem(KEY); } catch (e) {}
        set(desktop() && s !== '0', false);
    });
})();
</script>
