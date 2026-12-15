<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Developer Testing - Werewolf</title>
    <style>
        body{font-family:system-ui,-apple-system,sans-serif;background:#f5f6fa;color:#202333;margin:0;padding:28px}
        .wrap{max-width:960px;margin:auto}.card{background:white;border:1px solid #e5e7ef;border-radius:14px;padding:20px;margin:16px 0}
        h1,h2{margin-top:0}.muted{color:#687086}.row{display:flex;gap:12px;align-items:center;flex-wrap:wrap}
        input,select,button{font:inherit;padding:10px 12px;border:1px solid #d7dbea;border-radius:8px}
        button,.btn{background:#252b43;color:#fff;border:0;cursor:pointer;text-decoration:none;display:inline-block}
        .danger{background:#a52a3a}.player{display:flex;justify-content:space-between;align-items:center;padding:10px 0;border-top:1px solid #edf0f5}
        .ok{background:#e8f8ee;padding:12px;border-radius:8px}.warn{background:#fff6df;padding:12px;border-radius:8px}
        form{margin:0}.inline{display:inline}.small{font-size:13px}
    </style>
</head>
<body>
<div class="wrap">
    <p><a href="{{ route('werewolf.admin.dashboard') }}">← Dashboard admin</a></p>
    <h1>Developer Testing Mode</h1>
    <p class="muted">Buat room simulasi dan berpindah identitas pemain dari satu browser. Hanya aktif pada APP_ENV=local.</p>

    @if (session('ok')) <div class="ok">{{ session('ok') }}</div> @endif
    @if ($errors->any()) <div class="warn">{{ $errors->first() }}</div> @endif

    @if ($activeTestPlayerId)
        <div class="card">
            <strong>Identitas simulasi sedang aktif.</strong>
            <p class="muted small">Halaman game akan menggunakan pemain simulasi yang dipilih. Hentikan mode ini untuk kembali ke identitas cookie normal.</p>
            <form method="POST" action="{{ route('werewolf.admin.testing.stop') }}">
                @csrf <button type="submit">Kembali ke Moderator</button>
            </form>
        </div>
    @endif

    <section class="card">
        <h2>Buat room simulasi</h2>
        <form method="POST" action="{{ route('werewolf.admin.testing.create') }}" class="row">
            @csrf
            <input name="name" maxlength="60" placeholder="Nama room (opsional)" value="{{ old('name') }}">
            <label>Jumlah pemain
                <select name="player_count">
                    @foreach ([5,6,7,8,9,10,12,15,20,25,30] as $n)
                        <option value="{{ $n }}" @selected(old('player_count', 8) == $n)>{{ $n }}</option>
                    @endforeach
                </select>
            </label>
            <button type="submit">Buat simulasi</button>
        </form>
        <p class="muted small">Pemain dummy dibuat sebagai data room_players biasa, dengan token hash berbeda. Tidak ada cookie pemain dummy yang dibagikan.</p>
    </section>

    <section class="card">
        <h2>Room simulasi</h2>
        @forelse ($rooms as $room)
            <div style="padding:14px 0;border-top:1px solid #edf0f5">
                <div class="row" style="justify-content:space-between">
                    <div><strong>{{ $room->name }}</strong> <span class="muted small">({{ $room->code }})</span><br><span class="muted small">{{ $room->players_count }} pemain · {{ $room->status }}</span></div>
                    <div class="row">
                        <a class="btn" style="padding:10px 12px;border-radius:8px" href="{{ route('werewolf.admin.roles', $room->code) }}">Atur role</a>
                        @if ($room->status !== 'waiting')
                            <a class="btn" style="padding:10px 12px;border-radius:8px" href="{{ route('werewolf.admin.game', $room->code) }}">Panel game</a>
                        @endif
                    </div>
                </div>
                <div style="margin-top:10px">
                    @foreach ($room->players()->orderBy('id')->get() as $player)
                        <div class="player">
                            <span>{{ $player->name }} @if ($activeTestPlayerId == $player->id)<strong class="small">(aktif)</strong>@endif</span>
                            <form method="POST" action="{{ route('werewolf.admin.testing.switch', [$room->code, $player->id]) }}">
                                @csrf <button type="submit">Main sebagai pemain ini</button>
                            </form>
                        </div>
                    @endforeach
                </div>
                <form method="POST" action="{{ route('werewolf.admin.testing.destroy', $room->code) }}" onsubmit="return confirm('Hapus room simulasi beserta semua data permainannya?')" style="margin-top:12px">
                    @csrf @method('DELETE') <button class="danger" type="submit">Hapus simulasi</button>
                </form>
            </div>
        @empty
            <p class="muted">Belum ada room simulasi.</p>
        @endforelse
    </section>
</div>
</body>
</html>
