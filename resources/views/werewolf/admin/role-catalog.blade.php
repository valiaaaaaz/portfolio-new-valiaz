@extends('werewolf.layout')
@section('title', 'Roles · Werewolf')
@section('content')
@include('werewolf.admin._sidebar')
<div class="lg:pl-64">
    <main class="max-w-5xl mx-auto p-4 sm:p-6 space-y-4">
        @include('werewolf.admin._flash')
        <header class="py-3">
            <p class="eyebrow mb-2">Katalog karakter</p>
            <h1 class="text-3xl font-bold text-white">Roles</h1>
            <p class="text-slate-400 mt-2 max-w-2xl">Atur nama, deskripsi, dan tugas tiap role. Perubahan berlaku untuk semua room. Jumlah role per permainan diatur di lobby room.</p>
        </header>

        <form method="POST" action="{{ route('werewolf.admin.role-catalog.save') }}" class="space-y-3">
            @csrf
            @foreach($roles as $r)
                <article class="card p-4 sm:p-5">
                    <div class="flex items-center gap-3 mb-4">
                        <div class="h-10 w-10 rounded-xl bg-amber-400/10 border border-amber-300/15 flex items-center justify-center text-amber-300 text-lg">✦</div>
                        <div class="min-w-0 flex-1">
                            <p class="text-xs uppercase tracking-[.15em] text-slate-500">Role #{{ $loop->iteration }} · {{ $r->key }}</p>
                            <h3 class="text-lg font-semibold text-white">{{ $r->name }}</h3>
                        </div>
                    </div>
                    <div class="grid sm:grid-cols-2 gap-3">
                        <div>
                            <label class="label" for="name-{{ $r->id }}">Nama role</label>
                            <input id="name-{{ $r->id }}" class="input" name="roles[{{ $r->id }}][name]" value="{{ old("roles.$r->id.name", $r->name) }}" required maxlength="40">
                        </div>
                        <div>
                            <label class="label" for="description-{{ $r->id }}">Deskripsi</label>
                            <textarea id="description-{{ $r->id }}" rows="2" class="input" name="roles[{{ $r->id }}][description]">{{ old("roles.$r->id.description", $r->description) }}</textarea>
                        </div>
                        <div class="sm:col-span-2">
                            <label class="label" for="task-{{ $r->id }}">Tugas / kemampuan</label>
                            <textarea id="task-{{ $r->id }}" rows="2" class="input" name="roles[{{ $r->id }}][task_description]">{{ old("roles.$r->id.task_description", $r->task_description) }}</textarea>
                        </div>
                    </div>
                </article>
            @endforeach
            <button class="btn btn-primary w-full">Simpan semua role</button>
        </form>
    </main>
</div>
@endsection 
