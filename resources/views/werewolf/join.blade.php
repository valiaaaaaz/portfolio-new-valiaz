@extends('werewolf.layout')
@section('title', 'Gabung ' . $room->name)
@section('content')
<main class="max-w-md mx-auto p-6 min-h-screen flex flex-col justify-center gap-6">
    <div class="text-center">
        <div class="text-5xl">🌕</div>
        <h1 class="text-2xl font-extrabold mt-2">{{ $room->name }}</h1>
        <p class="text-slate-400">Kode room: <b class="tracking-widest">{{ $room->code }}</b></p>
    </div>
    @if($room->status === 'waiting')
        <form method="POST" action="{{ route('werewolf.join.store', $room->code) }}" class="card space-y-3">
            @csrf
            <div>
                <label class="label">Nama pemain</label>
                <input name="name" value="{{ old('name') }}" maxlength="30" required autofocus class="input">
            </div>
            @error('name')<p class="text-red-400 text-sm">{{ $message }}</p>@enderror
            <button class="btn btn-primary w-full">Bergabung</button>
        </form>
    @else
        <div class="card text-center text-slate-400">Permainan sudah dimulai atau selesai. Pemain baru tidak dapat bergabung.</div>
    @endif
</main>
@endsection
