@forelse($votes as $v)
    <div>{{ $v->voter->name }} → <b>{{ $v->target->name }}</b></div>
@empty
    <div class="text-slate-500">Belum ada suara.</div>
@endforelse
