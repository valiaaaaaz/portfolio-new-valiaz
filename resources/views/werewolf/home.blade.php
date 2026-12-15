@extends('werewolf.layout')
@section('title', 'Werewolf')
@section('content')
<main class="max-w-md mx-auto p-6 min-h-screen flex flex-col justify-center gap-6">
    <div class="text-center">
        <div class="text-6xl">🐺</div>
        <h1 class="text-3xl font-extrabold mt-2">Werewolf</h1>
        <p class="text-slate-400">Masukkan kode room untuk bergabung.</p>
    </div>
    <form method="POST" action="{{ route('werewolf.enter') }}" class="card space-y-3">
        @csrf
        <input name="code" value="{{ old('code') }}" maxlength="40" autocomplete="off" required
            class="input uppercase tracking-widest text-center text-2xl" placeholder="KODE ROOM">
        @error('code')<p class="text-red-400 text-sm">{{ $message }}</p>@enderror
        <button class="btn btn-primary w-full">Lanjut</button>
    </form>
    @if($me)
        <a href="{{ route('werewolf.player') }}" class="btn btn-ghost">Kembali ke permainan ({{ $me->name }})</a>
    @endif
    <a href="{{ route('werewolf.login') }}" class="text-center text-sm text-slate-500">Login admin</a>
</main>
@endsection
