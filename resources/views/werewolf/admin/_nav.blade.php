<header class="border-b border-white/10 bg-[#0b0d12]/85 backdrop-blur-xl sticky top-0 z-20">
    <div class="max-w-5xl mx-auto px-4 py-3 flex items-center gap-3 flex-wrap">
        <a href="{{ route('werewolf.admin.dashboard') }}" class="font-display text-xl font-bold tracking-wide text-white">🐺 <span class="text-amber-300">Werewolf</span></a>
        @isset($room)
            <span class="text-slate-600">/</span>
            <span>{{ $room->name }}</span>
            <span class="text-[10px] tracking-widest px-2.5 py-1 rounded-full bg-amber-400/10 text-amber-200 border border-amber-300/15">{{ strtoupper($room->status) }}</span>
            <nav class="flex gap-2 ml-auto text-sm">
                <a class="btn btn-ghost !py-1.5" href="{{ route('werewolf.admin.lobby', $room->code) }}">Lobby</a>
                <a class="btn btn-ghost !py-1.5" href="{{ route('werewolf.admin.roles', $room->code) }}">Roles</a>
                <a class="btn btn-ghost !py-1.5" href="{{ route('werewolf.admin.game', $room->code) }}">Game</a>
            </nav>
        @endisset
        <form method="POST" action="{{ route('werewolf.logout') }}" class="{{ isset($room) ? '' : 'ml-auto' }}">
            @csrf
            <button class="text-sm text-slate-400 hover:text-amber-200 transition">Logout</button>
        </form>
    </div>
</header>
