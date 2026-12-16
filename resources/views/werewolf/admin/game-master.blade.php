
@extends('werewolf.layout')
@section('title', 'Game Master · ' . $room->name)
@section('content')
@include('werewolf.admin._nav')
@php
    $clock = sprintf('%02d:%02d', intdiv($seconds, 60), $seconds % 60);
    $aliveCount = $alive->count();
    $playerCount = $assignments->count();
    $stage = [
        'roles' => ['01', 'Pemeriksaan role'],
        'intro' => ['02', 'Malam pengenalan'],
        'day' => ['03', 'Diskusi'],
        'voting' => ['04', 'Voting'],
        'elimination' => ['05', 'Konfirmasi hasil'],
        'voting-result' => ['05', 'Hasil voting'],
        'hunter' => ['05', 'Tembakan Hunter'],
        'night-actions' => ['06', 'Aksi malam'],
        'night-result' => ['07', 'Hasil malam'],
        'finished' => ['08', 'Permainan selesai'],
    ][$step] ?? ['00', 'Permainan'];
@endphp
<div id="gm-wrap" data-open="0" class="max-w-6xl mx-auto lg:flex lg:items-start lg:gap-4 lg:px-4">
@include('werewolf.admin._player_list')
<main class="flex-1 min-w-0 max-w-3xl mx-auto p-4 sm:p-6 space-y-4 text-slate-100">
    @include('werewolf.admin._flash')

    <header class="flex items-center justify-between gap-3">
        <div>
            <p class="text-xs uppercase tracking-[.18em] text-amber-300">Pemandu permainan</p>
            <h1 class="text-2xl sm:text-3xl font-bold">{{ $room->name }}</h1>
            <p class="text-sm text-slate-400">{{ $room->code }} · {{ $aliveCount }} dari {{ $playerCount }} pemain masih hidup</p>
        </div>
        <a href="{{ route('werewolf.admin.lobby', $room->code) }}" class="text-sm text-slate-400 hover:text-white">Lobby</a>
    </header>

    <div class="flex items-center gap-3">
        <span class="text-xs font-semibold text-amber-300">{{ $stage[0] }} / 08</span>
        <div class="h-1.5 rounded-full bg-white/10 flex-1 overflow-hidden"><div class="h-full bg-amber-400 rounded-full" style="width: {{ ((int)$stage[0] / 8) * 100 }}%"></div></div>
        <span class="text-xs text-slate-400">{{ $stage[1] }}</span>
    </div>

    <section class="rounded-2xl border border-white/10 bg-slate-900/70 p-4 sm:p-6 space-y-4">
        @if($step === 'roles')
            <div>
                <p class="text-xs uppercase tracking-widest text-amber-300">Sebelum permainan dimulai</p>
                <h2 class="text-2xl font-bold mt-1">Minta semua pemain memeriksa role</h2>
                <p class="text-slate-300 mt-2">Permainan sudah dimulai. Setiap pemain dapat membuka halaman pemain di perangkatnya untuk melihat role rahasia masing-masing. Moderator tidak perlu membacakan atau mencatat role mereka.</p>
            </div>
            <div class="rounded-xl bg-white/5 p-4 space-y-2">
                <div class="flex justify-between text-sm"><span class="text-slate-400">Pemain terdaftar</span><b>{{ $room->players()->count() }}</b></div>
                <div class="flex justify-between text-sm"><span class="text-slate-400">Role yang sudah dibagikan</span><b>{{ $assignments->count() }}</b></div>
                <div class="flex justify-between text-sm"><span class="text-slate-400">Status</span><b class="text-emerald-300">{{ $assignments->count() === $room->players()->count() ? 'Siap diperiksa' : 'Belum lengkap' }}</b></div>
            </div>
            <blockquote class="border-l-4 border-amber-400 bg-amber-400/10 rounded-r-xl p-4">“Silakan buka halaman masing-masing dan baca role kalian secara pribadi. Jangan tunjukkan atau sebutkan role kalian kepada pemain lain. Beri tahu saya jika semua sudah siap.”</blockquote>
            <div class="space-y-2">
                <p class="text-xs text-slate-400">Daftar pemain yang bergabung</p>
                <div class="grid grid-cols-2 sm:grid-cols-3 gap-2">
                    @foreach($assignments as $a)
                        <div class="rounded-lg bg-white/5 px-3 py-2 text-sm flex items-center gap-2"><span class="h-2 w-2 rounded-full bg-emerald-400"></span>{{ $a->player->name }}</div>
                    @endforeach
                </div>
            </div>
            <form method="POST" action="{{ route('werewolf.admin.game-master.roles-confirm', $room->code) }}">@csrf
                <button class="btn btn-primary w-full" {{ $assignments->count() !== $room->players()->count() || $assignments->isEmpty() ? 'disabled' : '' }}>Semua sudah melihat role</button>
            </form>

        @elseif($step === 'intro')
            <div>
                <p class="text-xs uppercase tracking-widest text-indigo-300">Malam pertama · Pengenalan</p>
                <h2 class="text-2xl font-bold mt-1">Semua pemain, pejamkan mata</h2>
                <p class="text-slate-300 mt-2">Malam ini hanya untuk pengenalan kelompok. Tidak ada pembunuhan dan tidak ada pemain yang dieliminasi.</p>
            </div>
            <blockquote class="rounded-xl bg-indigo-400/10 border border-indigo-300/20 p-4 text-lg leading-relaxed">“Malam telah tiba. Seluruh warga desa, silakan pejamkan mata. Para Werewolf, silakan buka mata dan kenali rekan satu kelompok kalian. Jangan bersuara. Jika sudah saling mengenali, silakan pejamkan mata kembali. Semua pemain tetap diam sampai saya membangunkan kalian.”</blockquote>
            <div class="rounded-xl bg-white/5 p-3 text-sm text-slate-300">Moderator: beri waktu secukupnya untuk Werewolf saling mengenali. Malam pengenalan ini tidak mencatat korban.</div>
            @if($cupidNeeded)
                <form method="POST" action="{{ route('werewolf.admin.game-master.night-action', $room->code) }}" class="space-y-3 rounded-xl bg-pink-400/10 border border-pink-300/20 p-4">@csrf
                    <input type="hidden" name="kind" value="cupid">
                    <p>“Cupid, silakan buka mata dan tunjuk dua pemain yang menjadi pasangan. Setelah itu pejamkan mata kembali.”</p>
                    <select class="input w-full" name="target" required><option value="">Pasangan 1</option>@foreach($alive as $a)<option value="{{ $a->player->id }}">{{ $a->player->name }}</option>@endforeach</select>
                    <select class="input w-full" name="target2" required><option value="">Pasangan 2</option>@foreach($alive as $a)<option value="{{ $a->player->id }}">{{ $a->player->name }}</option>@endforeach</select>
                    <button class="btn btn-primary w-full">Simpan pasangan</button>
                </form>
            @elseif($loverNames->isNotEmpty())
                <div class="rounded-xl bg-pink-400/10 p-3 text-sm">Pasangan: <b>{{ $loverNames->implode(' & ') }}</b></div>
            @endif
            <form method="POST" action="{{ route('werewolf.admin.game-master.intro-complete', $room->code) }}" class="space-y-3">@csrf
                <label class="block text-sm text-slate-300">Durasi diskusi pagi (detik)
                    <input class="input mt-1 w-full" type="number" name="seconds" min="1" max="10800" value="180" required>
                </label>
                <button class="btn btn-primary w-full" {{ $cupidNeeded ? 'disabled' : '' }}>Pengenalan selesai · Bangunkan warga</button>
            </form>

        @elseif($step === 'day')
            @php $firstDay = (int) $room->night_no === 1; @endphp
            <div>
                <p class="text-xs uppercase tracking-widest text-amber-300">Pagi{{ $firstDay ? ' pertama' : '' }} · Diskusi</p>
                <h2 class="text-2xl font-bold mt-1">Warga desa, silakan berdiskusi</h2>
                <p class="text-slate-300 mt-2">Bacakan instruksi, lalu biarkan pemain berdiskusi. Moderator dapat mengakhiri diskusi kapan saja.</p>
            </div>
            <blockquote class="rounded-xl bg-amber-400/10 border border-amber-300/20 p-4 text-lg">“Matahari telah terbit. Kalian memiliki waktu untuk berdiskusi dan mencari tahu siapa yang patut dicurigai. Silakan mulai berdiskusi.”</blockquote>
            @if($firstDay)
                <div class="rounded-xl bg-indigo-400/10 border border-indigo-300/20 p-3 text-sm text-indigo-100">Hari pertama: <b>tidak ada voting</b>. Setelah diskusi selesai, permainan langsung lanjut ke malam berikutnya.</div>
            @endif
            <div class="rounded-xl bg-slate-950/60 p-4 text-center">
                <p class="text-xs uppercase tracking-widest text-slate-400">Sisa waktu diskusi</p>
                <div id="gm-clock" data-seconds="{{ $seconds }}" data-running="{{ $timer->status === 'running' ? '1' : '0' }}" class="text-5xl font-bold tabular-nums mt-1">{{ $clock }}</div>
            </div>
            <form method="POST" action="{{ route('werewolf.admin.game-master.advance', $room->code) }}" class="space-y-2">@csrf
                @if($firstDay)
                    <input type="hidden" name="phase" value="night">
                    <label class="block text-sm text-slate-300">Durasi aksi malam (detik)
                        <input class="input mt-1 w-full" type="number" name="seconds" min="1" max="1800" value="30" required>
                    </label>
                    <button class="btn btn-primary w-full">Akhiri diskusi · Mulai malam berikutnya</button>
                @else
                    <input type="hidden" name="phase" value="voting">
                    <label class="block text-sm text-slate-300">Durasi voting (detik)
                        <input class="input mt-1 w-full" type="number" name="seconds" min="1" max="3600" value="60" required>
                    </label>
                    <button class="btn btn-primary w-full">Akhiri diskusi · Mulai voting</button>
                @endif
            </form>
            <p class="text-xs text-slate-500">
                @if($firstDay)
                    Default diskusi 3 menit. Tombol di atas boleh ditekan sebelum timer habis.
                @else
                    Default diskusi 3 menit dan voting 1 menit. Tombol di atas boleh ditekan sebelum timer habis.
                @endif
            </p>

        @elseif($step === 'voting')
            <div>
                <p class="text-xs uppercase tracking-widest text-violet-300">Pemungutan suara</p>
                <h2 class="text-2xl font-bold mt-1">Pemain sedang melakukan voting</h2>
                <p class="text-slate-300 mt-2">Suara masuk tercatat otomatis dari halaman pemain.</p>
            </div>
            <blockquote class="rounded-xl bg-violet-400/10 border border-violet-300/20 p-4 text-lg">“Waktu diskusi selesai. Sekarang pilih satu pemain yang menurut kalian paling mencurigakan. Waktu voting dimulai sekarang.”</blockquote>
            <div class="rounded-xl bg-slate-950/60 p-4 flex items-center justify-between">
                <div><p class="text-xs text-slate-400">Sisa waktu</p><div id="gm-clock" data-seconds="{{ $seconds }}" data-running="{{ $timer->status === 'running' ? '1' : '0' }}" class="text-4xl font-bold tabular-nums">{{ $clock }}</div></div>
                <div class="text-right"><p class="text-xs text-slate-400">Suara masuk</p><b id="vote-count" class="text-2xl">{{ $votesCount }}</b></div>
            </div>
            @include('werewolf.admin._votes')
            <form method="POST" action="{{ route('werewolf.admin.vote.close', $room->code) }}">@csrf
                <button class="btn btn-primary w-full">Tutup voting & hitung suara</button>
            </form>

        @elseif($step === 'elimination')
            <div>
                <p class="text-xs uppercase tracking-widest text-amber-300">Hasil voting</p>
                <h2 class="text-2xl font-bold mt-1">{{ $pending->name }} mendapat suara terbanyak</h2>
                <p class="text-slate-300 mt-2">Bacakan hasilnya. Setelah moderator mengonfirmasi, pemain akan dieliminasi dan role-nya dapat diumumkan.</p>
            </div>
            <blockquote class="rounded-xl bg-amber-400/10 border border-amber-300/20 p-4">“Voting telah selesai. Pemain yang memperoleh suara terbanyak adalah {{ $pending->name }}.”</blockquote>
            @include('werewolf.admin._votes')
            <form method="POST" action="{{ route('werewolf.admin.vote.confirm', $room->code) }}" class="space-y-3">@csrf
                <label class="flex gap-2 items-center text-sm text-slate-300"><input type="checkbox" name="reveal_role" value="1"> Umumkan role pemain yang dieliminasi</label>
                <button class="btn btn-primary w-full">Konfirmasi eliminasi</button>
            </form>

        @elseif($step === 'voting-result')
            <div>
                <p class="text-xs uppercase tracking-widest text-emerald-300">Voting selesai</p>
                <h2 class="text-2xl font-bold mt-1">{{ $room->announcement ?: 'Hasil voting sudah diproses.' }}</h2>
                <p class="text-slate-300 mt-2">Lanjutkan ke malam berikutnya. Moderator akan memandu aksi Werewolf dan Doctor dari satu layar.</p>
            </div>
            @include('werewolf.admin._votes')
            <form method="POST" action="{{ route('werewolf.admin.game-master.advance', $room->code) }}" class="space-y-2">@csrf
                <input type="hidden" name="phase" value="night">
                <label class="block text-sm text-slate-300">Durasi aksi malam (detik)
                    <input class="input mt-1 w-full" type="number" name="seconds" min="1" max="1800" value="30" required>
                </label>
                <button class="btn btn-primary w-full">Mulai malam berikutnya</button>
            </form>

        @elseif($step === 'hunter')
            <div>
                <p class="text-xs uppercase tracking-widest text-orange-300">Hunter tewas</p>
                <h2 class="text-2xl font-bold mt-1">{{ $hunter->player->name }} adalah Hunter</h2>
                <p class="text-slate-300 mt-2">Hunter membawa satu pemain bersamanya sebelum pergi.</p>
            </div>
            <blockquote class="rounded-xl bg-orange-400/10 border border-orange-300/20 p-4">“Hunter, kamu tereliminasi. Tunjuk satu pemain yang ikut tewas bersamamu.”</blockquote>
            <form method="POST" action="{{ route('werewolf.admin.game-master.hunter', $room->code) }}" class="space-y-3">@csrf
                <select class="input w-full" name="target" required><option value="">Pilih pemain</option>@foreach($alive as $a)<option value="{{ $a->player->id }}">{{ $a->player->name }}</option>@endforeach</select>
                <button class="btn btn-primary w-full">Tembak</button>
            </form>

        @elseif($step === 'night-actions')
            <div>
                <p class="text-xs uppercase tracking-widest text-red-300">Malam ke-{{ $room->night_no }}</p>
                @if($nightStep === 'werewolf')
                    <h2 class="text-2xl font-bold mt-1">Werewolf, bangun!</h2>
                    <p class="text-slate-300 mt-2">Minta kelompok Werewolf menunjuk satu pemain. Moderator langsung memilih nama pemain yang ditunjuk.</p>
                @elseif($nightStep === 'seer')
                    <h2 class="text-2xl font-bold mt-1">Seer, bangun!</h2>
                    <p class="text-slate-300 mt-2">Minta Seer menunjuk satu pemain yang ingin diperiksa. Hasil hanya ditampilkan kepada moderator.</p>
                @elseif($nightStep === 'protector')
                    <h2 class="text-2xl font-bold mt-1">{{ $protector->role->name }}, bangun!</h2>
                    <p class="text-slate-300 mt-2">Minta {{ $protector->role->name }} menunjuk satu pemain yang ingin dilindungi.</p>
                @elseif($nightStep === 'serial_killer')
                    <h2 class="text-2xl font-bold mt-1">Serial Killer, bangun!</h2>
                    <p class="text-slate-300 mt-2">Minta Serial Killer menunjuk satu pemain yang ingin dibunuh.</p>
                @elseif($nightStep === 'witch')
                    <h2 class="text-2xl font-bold mt-1">Witch, bangun!</h2>
                    <p class="text-slate-300 mt-2">Beritahu Witch korban Werewolf, lalu tanyakan apakah ia memakai ramuan.</p>
                @else
                    <h2 class="text-2xl font-bold mt-1">Semua aksi malam selesai</h2>
                    <p class="text-slate-300 mt-2">Periksa ringkasan rahasia di bawah, lalu proses hasil malam.</p>
                @endif
            </div>

            @if($seerResults->isNotEmpty())
                <div class="rounded-xl border border-indigo-300/20 bg-indigo-400/10 p-4 space-y-2">
                    <p class="text-xs uppercase tracking-widest text-indigo-200">Informasi rahasia moderator · Seer</p>
                    @foreach($seerResults as $result)
                        <p class="text-sm">{{ $result->actor?->name ?? 'Seer' }} memeriksa <b>{{ $result->target?->name ?? 'pemain' }}</b>: <b>{{ $result->result }}</b>.</p>
                    @endforeach
                    <p class="text-xs text-indigo-100/70">Sampaikan hasil ini secara diam-diam kepada Seer. Jangan bacakan kepada pemain lain.</p>
                </div>
            @endif

            @if($nightStep === 'werewolf')
                <blockquote class="rounded-xl bg-red-400/10 border border-red-300/20 p-4">“Para Werewolf, silakan buka mata. Pilih satu pemain yang ingin kalian serang malam ini. Jika sudah, pejamkan mata kembali.”</blockquote>
                <form method="POST" action="{{ route('werewolf.admin.game-master.night-action', $room->code) }}" class="space-y-3">@csrf
                    <input type="hidden" name="kind" value="kill">
                    <label class="block text-sm text-slate-300">Pemain yang ditunjuk Werewolf
                        <select class="input mt-1 w-full" name="target" required><option value="">Pilih pemain</option>@foreach($alive as $a)<option value="{{ $a->player->id }}">{{ $a->player->name }}</option>@endforeach</select>
                    </label>
                    <button class="btn btn-primary w-full">Simpan pilihan · Lanjut</button>
                </form>
            @elseif($nightStep === 'seer')
                <blockquote class="rounded-xl bg-indigo-400/10 border border-indigo-300/20 p-4">“Seer, silakan buka mata. Tunjuk satu pemain yang ingin kamu periksa. Setelah itu pejamkan mata kembali.”</blockquote>
                <form method="POST" action="{{ route('werewolf.admin.game-master.night-action', $room->code) }}" class="space-y-3">@csrf
                    <input type="hidden" name="kind" value="seer">
                    <label class="block text-sm text-slate-300">Pemain yang diperiksa Seer
                        <select class="input mt-1 w-full" name="target" required><option value="">Pilih pemain</option>@foreach($alive as $a)<option value="{{ $a->player->id }}">{{ $a->player->name }}</option>@endforeach</select>
                    </label>
                    <button class="btn btn-primary w-full">Periksa pemain · Lanjut</button>
                </form>
            @elseif($nightStep === 'protector')
                <blockquote class="rounded-xl bg-emerald-400/10 border border-emerald-300/20 p-4">“{{ $protector->role->name }}, silakan buka mata. Tunjuk satu pemain yang ingin kamu lindungi. Setelah itu pejamkan mata kembali.”</blockquote>
                <form method="POST" action="{{ route('werewolf.admin.game-master.night-action', $room->code) }}" class="space-y-3">@csrf
                    <input type="hidden" name="kind" value="protect">
                    <label class="block text-sm text-slate-300">Pemain yang dilindungi
                        <select class="input mt-1 w-full" name="target" required><option value="">Pilih pemain</option>@foreach($alive as $a)<option value="{{ $a->player->id }}">{{ $a->player->name }}</option>@endforeach</select>
                    </label>
                    <button class="btn btn-primary w-full">Simpan perlindungan · Lanjut</button>
                </form>
            @elseif($nightStep === 'serial_killer')
                <blockquote class="rounded-xl bg-red-400/10 border border-red-300/20 p-4">“Serial Killer, silakan buka mata. Tunjuk satu pemain yang ingin kamu bunuh. Setelah itu pejamkan mata kembali.”</blockquote>
                <form method="POST" action="{{ route('werewolf.admin.game-master.night-action', $room->code) }}" class="space-y-3">@csrf
                    <input type="hidden" name="kind" value="sk">
                    <select class="input w-full" name="target" required><option value="">Pilih pemain</option>@foreach($alive as $a)<option value="{{ $a->player->id }}">{{ $a->player->name }}</option>@endforeach</select>
                    <button class="btn btn-primary w-full">Simpan pilihan · Lanjut</button>
                </form>
            @elseif($nightStep === 'witch')
                <blockquote class="rounded-xl bg-fuchsia-400/10 border border-fuchsia-300/20 p-4">“Witch, silakan buka mata. Korban Werewolf malam ini: {{ $wolfVictim ?? 'tidak ada' }}. Apakah kamu ingin memakai ramuan?”</blockquote>
                <form method="POST" action="{{ route('werewolf.admin.game-master.night-action', $room->code) }}" class="space-y-3">@csrf
                    <input type="hidden" name="kind" value="witch">
                    @if($potions['heal'] && $wolfVictim)
                        <label class="flex gap-2 items-center text-sm text-slate-300"><input type="checkbox" name="heal" value="1"> Ramuan penyembuh: selamatkan {{ $wolfVictim }}</label>
                    @endif
                    @if($potions['poison'])
                        <label class="block text-sm text-slate-300">Ramuan racun
                            <select class="input mt-1 w-full" name="poison"><option value="">Tidak meracuni</option>@foreach($alive as $a)<option value="{{ $a->player->id }}">{{ $a->player->name }}</option>@endforeach</select>
                        </label>
                    @endif
                    <button class="btn btn-primary w-full">Simpan · Lanjut</button>
                </form>
            @else
                <blockquote class="rounded-xl bg-emerald-400/10 border border-emerald-300/20 p-4">“Semua pemain, tetap pejamkan mata. Malam segera berakhir.”</blockquote>
                <form method="POST" action="{{ route('werewolf.admin.game-master.night-resolve', $room->code) }}" class="space-y-3">@csrf
                    <label class="flex gap-2 items-center text-sm text-slate-300"><input type="checkbox" name="announce_name" value="1" checked> Sebutkan nama korban saat pagi</label>
                    <label class="flex gap-2 items-center text-sm text-slate-300"><input type="checkbox" name="reveal_role" value="1"> Umumkan role korban</label>
                    <button class="btn btn-primary w-full">Proses hasil malam</button>
                </form>
            @endif

        @elseif($step === 'night-result')
            <div>
                <p class="text-xs uppercase tracking-widest text-emerald-300">Hasil malam ke-{{ $room->night_no }}</p>
                <h2 class="text-2xl font-bold mt-1">Hasil aksi malam sudah diproses</h2>
            </div>
            <div class="rounded-xl bg-emerald-400/10 border border-emerald-300/20 p-4">
                <p class="font-semibold">Hasil untuk moderator</p>
                <p class="mt-1">{{ $lastNightEvent?->description ?? $room->announcement ?? 'Tidak ada korban malam ini.' }}</p>
                <p class="text-sm text-slate-300 mt-2">Pengumuman kepada pemain: {{ $room->announcement ?: 'Tidak ada korban tewas malam ini.' }}</p>
            </div>
            <form method="POST" action="{{ route('werewolf.admin.game-master.advance', $room->code) }}" class="space-y-2">@csrf
                <input type="hidden" name="phase" value="day">
                <label class="block text-sm text-slate-300">Durasi diskusi (detik)
                    <input class="input mt-1 w-full" type="number" name="seconds" min="1" max="10800" value="180" required>
                </label>
                <button class="btn btn-primary w-full">Bangunkan warga · Mulai diskusi</button>
            </form>

        @else
            <div>
                <p class="text-xs uppercase tracking-widest text-emerald-300">Permainan selesai</p>
                <h2 class="text-2xl font-bold mt-1">{{ $room->winner ? $room->winnerLabel() . ' menang!' : 'Permainan diakhiri' }}</h2>
            </div>
            @if($room->show_results)
                <p class="text-emerald-300">Hasil akhir sudah ditampilkan ke pemain.</p>
            @else
                <form method="POST" action="{{ route('werewolf.admin.reveal', $room->code) }}">@csrf
                    <button class="btn btn-primary w-full">Tampilkan hasil akhir ke pemain</button>
                </form>
            @endif
        @endif
    </section>

    @if(!in_array($step, ['roles', 'intro', 'finished'], true))
        <section class="rounded-xl border border-white/10 bg-slate-900/40 p-3">
            <div class="flex items-center justify-between text-sm"><span class="text-slate-400">Pemain masih hidup</span><b>{{ $aliveCount }} / {{ $playerCount }}</b></div>
            <div class="flex flex-wrap gap-2 mt-2">@foreach($alive as $a)<span class="rounded-full bg-white/5 px-3 py-1 text-sm">{{ $a->player->name }}</span>@endforeach</div>
        </section>
    @endif

    @if($step !== 'finished')
        <form method="POST" action="{{ route('werewolf.admin.end', $room->code) }}" onsubmit="return confirm('Akhiri permainan sekarang?')">@csrf
            <button class="text-sm text-slate-500 hover:text-red-300">Akhiri permainan</button>
        </form>
    @endif
</main>
</div>
@endsection
@push('scripts')
<script>
(() => {
  const clock = document.getElementById('gm-clock');
  if (!clock || clock.dataset.running !== '1') return;
  let remaining = Number(clock.dataset.seconds || 0);
  const render = () => {
    clock.textContent = String(Math.floor(remaining / 60)).padStart(2, '0') + ':' + String(remaining % 60).padStart(2, '0');
  };
  render();
  const tick = () => { remaining = Math.max(0, remaining - 1); render(); if (remaining > 0) window.setTimeout(tick, 1000); };
  window.setTimeout(tick, 1000);
})();
</script>
<script>
(() => {
  const el = document.getElementById('vote-count');
  if (!el) return;
  setInterval(async () => {
    try {
      const r = await fetch("{{ route('werewolf.admin.game-master.votes', $room->code) }}", {headers: {Accept: 'application/json'}});
      if (r.ok) {
        const j = await r.json();
        el.textContent = j.count;
        document.getElementById('vote-list').innerHTML = j.html;
      }
    } catch (e) {}
  }, 2000);
})();
</script>
@endpush
