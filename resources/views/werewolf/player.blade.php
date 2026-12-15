@extends('werewolf.layout')
@section('title', 'Werewolf')
@section('content')
<main id="live" class="max-w-xl mx-auto p-4 sm:py-8">{!! $live !!}</main>
@endsection

@push('scripts')
<script>
    let roleShown = false;
    const applyRole = () => {
        document.querySelectorAll('[data-role-body]').forEach(e => e.classList.toggle('hidden', !roleShown));
        document.querySelectorAll('[data-toggle-role]').forEach(b => b.textContent = roleShown ? 'Sembunyikan role' : 'Tampilkan role');
    };
    applyRole();

    const refresh = livePoll("{{ route('werewolf.player.state') }}", 'live', j => {
        applyRole();
        @if($lobby)
        if (j.status !== 'waiting') location.href = "{{ route('werewolf.player') }}";
        @endif
    });

    document.addEventListener('click', async e => {
        if (e.target.closest('[data-toggle-role]')) { roleShown = !roleShown; applyRole(); return; }
        const vb = e.target.closest('[data-vote]');
        if (!vb) return;
        const r = await fetch("{{ route('werewolf.player.vote') }}", {
            method: 'POST',
            headers: {'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF, Accept: 'application/json'},
            body: JSON.stringify({target_id: vb.dataset.vote}),
        });
        if (!r.ok) { const j = await r.json().catch(() => ({})); alert(j.error || 'Gagal mengirim suara.'); }
        refresh();
    });
</script>
@endpush
