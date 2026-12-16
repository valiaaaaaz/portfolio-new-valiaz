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

    let sending = false;
    document.addEventListener('click', async e => {
        if (e.target.closest('[data-toggle-role]')) { roleShown = !roleShown; applyRole(); return; }
        const vb = e.target.closest('[data-vote]');
        if (!vb || sending) return;
        sending = true;
        refresh.stop();
        // Tandai pilihan seketika, sebelum server menjawab.
        document.querySelectorAll('[data-vote]').forEach(b => {
            b.classList.toggle('btn-primary', b === vb);
            b.classList.toggle('btn-ghost', b !== vb);
        });
        try {
            const r = await fetch("{{ route('werewolf.player.vote') }}", {
                method: 'POST',
                headers: {'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF, Accept: 'application/json'},
                body: JSON.stringify({target_id: vb.dataset.vote}),
            });
            if (!r.ok) { const j = await r.json().catch(() => ({})); alert(j.error || 'Gagal mengirim suara.'); }
        } catch (err) {
            alert('Koneksi bermasalah, suara belum terkirim.');
        } finally {
            sending = false;
            refresh(true); // samakan lagi dengan data server
        }
    });
</script>
@endpush
