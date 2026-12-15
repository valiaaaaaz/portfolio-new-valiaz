<div class="text-sm text-slate-400 mb-2">{{ $players->count() }} pemain bergabung</div>
<ul class="grid gap-2 sm:grid-cols-2">
    @forelse($players as $pl)
        <li class="bg-slate-800 rounded-xl px-3 py-2">{{ $pl->name }}</li>
    @empty
        <li class="text-slate-500">Belum ada pemain.</li>
    @endforelse
</ul>
