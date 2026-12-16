<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Werewolf')</title>
    {{-- shortcut: Tailwind via CDN agar tidak bergantung build Vite portfolio; pindah ke build sendiri bila mau produksi --}}
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@600;700;800&display=swap" rel="stylesheet">
    <style type="text/tailwindcss">
        @layer components {
            .card { @apply bg-[#151820]/90 border border-white/10 rounded-2xl p-5 shadow-xl shadow-black/20 }
            .btn { @apply inline-flex items-center justify-center rounded-xl px-4 py-2.5 font-semibold transition duration-200 disabled:opacity-40 active:scale-[.98] }
            .btn-primary { @apply bg-[#9f303b] hover:bg-[#bd3b49] text-white shadow-lg shadow-red-950/30 }
            .btn-ghost { @apply bg-white/[.06] hover:bg-white/[.11] border border-white/[.08] text-slate-100 }
            .input { @apply w-full rounded-xl bg-[#0d1016] border border-white/10 px-3.5 py-3 text-slate-100 placeholder:text-slate-600 focus:outline-none focus:border-amber-500/70 focus:ring-2 focus:ring-amber-500/10 }
            .label { @apply block text-xs uppercase tracking-[.14em] font-semibold text-slate-400 mb-2 }
        }
    </style>
    <style>
        :root { color-scheme: dark; }
        body { font-family:'DM Sans',sans-serif; background:radial-gradient(ellipse at 15% 0%,rgba(116,35,46,.22),transparent 38%),radial-gradient(ellipse at 90% 20%,rgba(133,102,48,.10),transparent 30%),#0b0d12; }
        h1,h2,h3,.font-display { font-family:'Playfair Display',serif; }
        main { position:relative; }
        main:before { content:''; position:fixed; inset:0; pointer-events:none; opacity:.12; background-image:url("data:image/svg+xml,%3Csvg viewBox='0 0 180 180' xmlns='http://www.w3.org/2000/svg'%3E%3Cfilter id='n'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='.8' numOctaves='3' stitchTiles='stitch'/%3E%3C/filter%3E%3Crect width='100%25' height='100%25' filter='url(%23n)' opacity='.18'/%3E%3C/svg%3E"); z-index:-1; }
        .card { backdrop-filter:blur(14px); transition:border-color .2s,transform .2s; }
        .card:hover { border-color:rgba(214,173,100,.22); }
        .btn:focus-visible,.input:focus-visible { outline:2px solid #d6ad64; outline-offset:2px; }
        ::selection { background:#9f303b;color:white; }
        .eyebrow { color:#d6ad64; letter-spacing:.2em; text-transform:uppercase; font-size:.68rem; font-weight:700; }
        @media (prefers-reduced-motion:reduce) { *,*:before,*:after { scroll-behavior:auto!important; transition:none!important; animation:none!important; } }
    </style>
</head>
<body class="min-h-screen text-slate-200 antialiased">
@yield('content')
<script>
    const CSRF = document.querySelector('meta[name=csrf-token]').content;

    // Polling sederhana: ganti isi #target dengan html dari server. Mengembalikan fungsi refresh.
    function livePoll(url, target, onData, ms = 3000) {
        const el = document.getElementById(target);
        let t, last, seq = 0;
        const tick = async (force) => {
            clearTimeout(t);
            const mine = ++seq;
            try {
                const r = await fetch(url, {headers: {Accept: 'application/json'}});
                if (r.ok) {
                    const j = await r.json();
                    if (mine !== seq) return; // respons lama, abaikan
                    // Jam server selalu berubah; abaikan agar tombol tidak diganti tanpa perlu.
                    const key = j.html.replace(/data-now="\d+"/, '').replace(/(data-remaining="\d+">)[^<]*/, '$1');
                    if (force === true || key !== last) { el.innerHTML = j.html; last = key; }
                    if (onData) onData(j);
                }
            } catch (e) {}
            if (mine === seq) t = setTimeout(tick, ms);
        };
        tick.stop = () => { seq++; clearTimeout(t); };
        t = setTimeout(tick, ms);
        return tick;
    }

    // Countdown dihitung dari timestamp server (data-ends/data-now), jadi akurat setelah refresh.
    const fmt = s => { s = Math.max(0, Math.ceil(s)); return String(Math.floor(s / 60)).padStart(2, '0') + ':' + String(s % 60).padStart(2, '0'); };
    setInterval(() => {
        const el = document.getElementById('timer');
        if (!el) return;
        if (!el.dataset.loaded) el.dataset.loaded = Date.now();
        const d = el.dataset;
        const rem = d.status === 'running' ? (d.ends - d.now - (Date.now() - d.loaded)) / 1000 : +d.remaining;
        el.textContent = fmt(rem);
        const over = d.status === 'running' && rem <= 0;
        document.querySelectorAll('[data-timeup]').forEach(e => e.classList.toggle('hidden', !over));
    }, 250);
</script>
@stack('scripts')
</body>
</html>
