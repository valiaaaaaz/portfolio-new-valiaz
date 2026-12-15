@if(session('ok'))
    <div class="card border-emerald-700 text-emerald-300 mb-4">{{ session('ok') }}</div>
@endif
@if($errors->any())
    <div class="card border-red-700 text-red-300 mb-4">
        @foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach
    </div>
@endif
