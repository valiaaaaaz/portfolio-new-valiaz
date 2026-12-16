@php
    $link = fn ($on) => 'flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition '
        . ($on ? 'bg-amber-400/10 text-amber-200 ring-1 ring-amber-300/20' : 'text-slate-400 hover:bg-white/[.06] hover:text-slate-100');
    $icon = 'h-5 w-5 shrink-0';
@endphp

{{-- Top bar khusus mobile --}}
<div class="lg:hidden sticky top-0 z-30 flex items-center gap-3 border-b border-white/10 bg-[#0b0d12]/90 backdrop-blur-xl px-4 py-3">
    <button type="button" id="sb-open" aria-label="Buka menu" class="h-9 w-9 rounded-lg border border-white/10 bg-white/[.05] text-slate-200">☰</button>
    <span class="font-display text-lg font-bold text-white">🐺 <span class="text-amber-300">Werewolf</span></span>
</div>

<div id="sb-backdrop" class="fixed inset-0 z-40 hidden bg-black/60 lg:hidden"></div>

<aside id="sb" class="fixed inset-y-0 left-0 z-50 w-64 -translate-x-full lg:translate-x-0 transition-transform duration-200 flex flex-col border-r border-white/10 bg-[#0b0d12]">
    <div class="h-16 shrink-0 px-5 flex items-center justify-between border-b border-white/10">
        <a href="{{ route('werewolf.admin.dashboard') }}" class="font-display text-xl font-bold tracking-wide text-white">🐺 <span class="text-amber-300">Werewolf</span></a>
        <button type="button" id="sb-close" aria-label="Tutup menu" class="lg:hidden text-slate-400 hover:text-white">✕</button>
    </div>

    <nav class="flex-1 overflow-y-auto p-3 space-y-1">
        <p class="px-3 pt-2 pb-1 text-[10px] uppercase tracking-[.2em] text-slate-600">Menu</p>

        <a href="{{ route('werewolf.admin.dashboard') }}" class="{{ $link(request()->routeIs('werewolf.admin.dashboard')) }}">
            <svg class="{{ $icon }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 11l9-8 9 8"/><path d="M5 10v10h14V10"/></svg>
            Rooms
        </a>

        <a href="{{ route('werewolf.admin.role-catalog') }}" class="{{ $link(request()->routeIs('werewolf.admin.role-catalog')) }}">
            <svg class="{{ $icon }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="4"/><path d="M4 20c0-4 4-6 8-6s8 2 8 6"/></svg>
            Roles
        </a>

        @if(app()->environment('local'))
            <p class="px-3 pt-4 pb-1 text-[10px] uppercase tracking-[.2em] text-slate-600">Developer</p>
            <a href="{{ route('werewolf.admin.testing') }}" class="{{ $link(request()->routeIs('werewolf.admin.testing')) }}">
                <svg class="{{ $icon }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M9 3h6M10 3v6l-5 9a2 2 0 001.8 3h10.4A2 2 0 0019 18l-5-9V3"/></svg>
                Testing
            </a>
        @endif
    </nav>

    <div class="shrink-0 border-t border-white/10 p-3">
        <div class="px-3 pb-2 text-xs text-slate-500 truncate">{{ auth()->user()->name ?? auth()->user()->email }}</div>
        <form method="POST" action="{{ route('werewolf.logout') }}">
            @csrf
            <button class="{{ $link(false) }} w-full">
                <svg class="{{ $icon }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4"/><path d="M16 17l5-5-5-5"/><path d="M21 12H9"/></svg>
                Keluar
            </button>
        </form>
    </div>
</aside>

<script>
(() => {
    const sb = document.getElementById('sb');
    const backdrop = document.getElementById('sb-backdrop');
    const set = open => {
        sb.classList.toggle('-translate-x-full', !open);
        backdrop.classList.toggle('hidden', !open);
    };
    document.getElementById('sb-open').addEventListener('click', () => set(true));
    document.getElementById('sb-close').addEventListener('click', () => set(false));
    backdrop.addEventListener('click', () => set(false));
})();
</script>
