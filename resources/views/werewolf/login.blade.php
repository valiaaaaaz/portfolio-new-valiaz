@extends('werewolf.layout')
@section('title', 'Login Admin')
@section('content')
<main class="max-w-md mx-auto p-6 min-h-screen flex flex-col justify-center gap-6">
    <h1 class="text-2xl font-extrabold text-center">🐺 Login Admin Werewolf</h1>
    <form method="POST" action="{{ route('werewolf.login.store') }}" class="card space-y-3">
        @csrf
        <div><label class="label">Email</label><input type="email" name="email" value="{{ old('email') }}" required class="input"></div>
        <div><label class="label">Password</label><input type="password" name="password" required class="input"></div>
        @error('email')<p class="text-red-400 text-sm">{{ $message }}</p>@enderror
        <button class="btn btn-primary w-full">Masuk</button>
    </form>
</main>
@endsection
