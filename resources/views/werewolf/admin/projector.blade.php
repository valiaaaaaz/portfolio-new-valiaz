@extends('werewolf.layout')
@section('title', 'Projector · ' . $room->name)
@section('content')
<style>
    body{background:#07080d;color:#f7f0e5;overflow:hidden}
    .projector{min-height:100vh;position:relative;isolation:isolate;overflow:hidden;background:radial-gradient(ellipse at 50% 110%,rgba(118,24,36,.28),transparent 48%),radial-gradient(ellipse at 15% 15%,rgba(53,65,83,.2),transparent 40%),#07080d}
    .projector:before{content:"";position:absolute;inset:-20%;z-index:-1;opacity:.55;background:radial-gradient(ellipse at 50% 50%,transparent 30%,#000 80%),repeating-linear-gradient(112deg,transparent 0 80px,rgba(255,255,255,.012) 82px 84px);animation:drift 24s linear infinite}
    .mist{position:absolute;inset:auto -20% -18%;height:55%;pointer-events:none;opacity:.13;filter:blur(38px);background:radial-gradient(ellipse, #a6aab4 0%,transparent 68%);animation:mist 14s ease-in-out infinite alternate}
    @keyframes drift{to{transform:translate3d(3%,2%,0) rotate(2deg)}}@keyframes mist{to{transform:translateX(12%) scale(1.2);opacity:.2}}
    .grain{position:absolute;inset:0;pointer-events:none;opacity:.08;background-image:url("data:image/svg+xml,%3Csvg viewBox='0 0 180 180' xmlns='http://www.w3.org/2000/svg'%3E%3Cfilter id='n'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='.8' numOctaves='3' stitchTiles='stitch'/%3E%3C/filter%3E%3Crect width='100%25' height='100%25' filter='url(%23n)'/%3E%3C/svg%3E")}
    .screen{position:relative;z-index:1;min-height:100vh;display:flex;flex-direction:column;padding:clamp(22px,4vw,58px);max-width:1800px;margin:auto}
    .gold{color:#d8b878}.muted{color:#9898a1}.display{font-family:'Playfair Display',serif}
    .phase-pill{border:1px solid rgba(216,184,120,.35);background:rgba(216,184,120,.07);padding:9px 16px;border-radius:99px;letter-spacing:.22em;text-transform:uppercase;font-size:11px}
    .clock{font-variant-numeric:tabular-nums;letter-spacing:-.06em;text-shadow:0 0 50px rgba(216,184,120,.12)}
    .panel{background:linear-gradient(145deg,rgba(255,255,255,.055),rgba(255,255,255,.018));border:1px solid rgba(255,255,255,.1);box-shadow:0 24px 90px rgba(0,0,0,.25);backdrop-filter:blur(12px)}
    .bar{height:3px;background:rgba(255,255,255,.09);overflow:hidden}.bar>i{display:block;height:100%;width:0;background:linear-gradient(90deg,#8d2936,#d8b878);transition:width .4s}
    .reveal{animation:reveal .8s cubic-bezier(.2,.8,.2,1) both}@keyframes reveal{from{opacity:0;transform:translateY(18px);filter:blur(7px)}to{opacity:1;transform:none;filter:blur(0)}}
    .pulse{animation:pulse 2.4s ease-in-out infinite}@keyframes pulse{50%{text-shadow:0 0 50px rgba(170,40,55,.55)}}
    .wolfmark{font-size:clamp(50px,8vw,100px);filter:drop-shadow(0 0 35px rgba(150,30,45,.4))}
    .vote-row{display:grid;grid-template-columns:minmax(0,1fr) auto;gap:16px;align-items:center;padding:13px 0;border-bottom:1px solid rgba(255,255,255,.08)}
    .vote-row:last-child{border:0}.vote-track{height:5px;background:#ffffff12;border-radius:8px;margin-top:8px;overflow:hidden}.vote-track i{display:block;height:100%;background:linear-gradient(90deg,#8e2c38,#d8b878)}
    /* Fallback utility classes: projector tetap terbaca saat tanpa internet/Tailwind CDN. */
    .flex{display:flex}.grid{display:grid}.hidden{display:none!important}.items-center{align-items:center}.items-start{align-items:flex-start}.justify-between{justify-content:space-between}.justify-center{justify-content:center}.flex-1{flex:1 1 0%}.flex-col{flex-direction:column}.flex-wrap{flex-wrap:wrap}.text-center{text-align:center}.text-right{text-align:right}.font-semibold{font-weight:600}.font-bold{font-weight:700}.uppercase{text-transform:uppercase}.rounded-2xl{border-radius:1rem}.rounded-3xl{border-radius:1.5rem}.border-b{border-bottom:1px solid rgba(255,255,255,.1)}.border-t{border-top:1px solid rgba(255,255,255,.1)}.gap-4{gap:1rem}.gap-5{gap:1.25rem}.mt-1{margin-top:.25rem}.mt-2{margin-top:.5rem}.mt-3{margin-top:.75rem}.mt-4{margin-top:1rem}.mt-5{margin-top:1.25rem}.mt-7{margin-top:1.75rem}.mt-14{margin-top:3.5rem}.mb-2{margin-bottom:.5rem}.mb-4{margin-bottom:1rem}.mb-7{margin-bottom:1.75rem}.mb-8{margin-bottom:2rem}.p-5{padding:1.25rem}.py-8{padding-top:2rem;padding-bottom:2rem}.pt-4{padding-top:1rem}.pb-5{padding-bottom:1.25rem}.w-full{width:100%}.max-w-4xl{max-width:56rem}.max-w-5xl{max-width:64rem}.mx-auto{margin-left:auto;margin-right:auto}.text-xs{font-size:.75rem}.text-lg{font-size:1.125rem}.text-xl{font-size:1.25rem}.text-2xl{font-size:1.5rem}.text-3xl{font-size:1.875rem}.text-4xl{font-size:2.25rem}.text-5xl{font-size:3rem}.text-7xl{font-size:4.5rem}.tracking-wide{letter-spacing:.025em}.tracking-widest{letter-spacing:.1em}.shrink-0{flex-shrink:0}.gap-4{gap:1rem}
    @media(min-width:640px){.sm\\:text-2xl{font-size:1.5rem}.sm\\:text-3xl{font-size:1.875rem}.sm\\:text-4xl{font-size:2.25rem}.sm\\:text-5xl{font-size:3rem}.sm\\:text-6xl{font-size:3.75rem}.sm\\:text-7xl{font-size:4.5rem}.sm\\:text-8xl{font-size:6rem}.sm\\:p-6{padding:1.5rem}.sm\\:p-9{padding:2.25rem}.sm\\:p-10{padding:2.5rem}.sm\\:grid-cols-2{grid-template-columns:repeat(2,minmax(0,1fr))}.sm\\:flex-row{flex-direction:row}}
    .tools{position:fixed;right:18px;bottom:18px;z-index:5;display:flex;gap:8px}.tool{border:1px solid #ffffff25;background:#101219dd;color:#eee;border-radius:999px;padding:10px 14px;font-size:12px}
    @media(max-width:700px){.screen{padding:20px}.main-grid{grid-template-columns:1fr!important}.clock{font-size:clamp(76px,20vw,140px)!important}.vote-panel{display:none}}
    @media(prefers-reduced-motion:reduce){*,*:before,*:after{animation:none!important;transition:none!important}}
</style>
<div class="projector" id="projector">
    <div class="mist"></div><div class="grain"></div>
    <div class="screen">
        <header class="flex items-center justify-between gap-4 border-b border-white/10 pb-5">
            <div><p class="text-[10px] sm:text-xs tracking-[.35em] uppercase gold">The village falls silent</p><h1 class="display text-xl sm:text-2xl mt-1" id="room-name">{{ $room->name }}</h1></div>
            <div class="text-right"><p class="text-[10px] tracking-[.25em] uppercase muted">Room</p><p class="font-bold tracking-[.25em]">{{ $room->code }}</p></div>
        </header>
        <main class="flex-1 flex flex-col justify-center py-8">
            <section id="live-view" class="reveal">
                <div class="text-center mb-8">
                    <div class="wolfmark mb-2" id="symbol">🌙</div>
                    <div class="phase-pill inline-block gold" id="phase-label">MENUNGGU PERMAINAN</div>
                    <h2 class="display text-3xl sm:text-5xl lg:text-6xl mt-5" id="headline">Malam menyimpan rahasia.</h2>
                    <p class="muted mt-3 tracking-wide" id="subline">Setiap suara dapat mengubah nasib desa.</p>
                </div>
                <div class="main-grid grid grid-cols-2 gap-5 max-w-5xl mx-auto w-full">
                    <div class="panel rounded-3xl p-6 sm:p-10 text-center flex flex-col justify-center">
                        <p class="text-[10px] sm:text-xs tracking-[.3em] uppercase muted mb-3">Waktu tersisa</p>
                        <div class="display clock text-7xl sm:text-8xl lg:text-[clamp(100px,14vw,190px)] gold" id="clock">--:--</div>
                        <div class="bar mt-6"><i id="timer-bar"></i></div>
                        <p class="text-xs muted mt-4" id="timer-caption">Menunggu moderator memulai fase</p>
                    </div>
                    <div class="panel rounded-3xl p-6 sm:p-9 flex flex-col justify-center">
                        <div class="flex items-center justify-between mb-7"><p class="text-xs tracking-[.25em] uppercase muted">Catatan desa</p><span class="text-xs gold" id="night-no">MALAM —</span></div>
                        <div class="grid grid-cols-2 gap-4 text-center">
                            <div class="rounded-2xl bg-white/[.035] p-5"><p class="text-4xl sm:text-5xl font-semibold" id="alive">—</p><p class="text-[10px] uppercase tracking-widest muted mt-2">Masih hidup</p></div>
                            <div class="rounded-2xl bg-white/[.035] p-5"><p class="text-4xl sm:text-5xl font-semibold" id="total">—</p><p class="text-[10px] uppercase tracking-widest muted mt-2">Pemain</p></div>
                        </div>
                        <div class="mt-7 pt-5 border-t border-white/10 text-center"><p class="text-[10px] uppercase tracking-[.25em] muted">Pengumuman</p><p class="display text-lg sm:text-xl mt-2" id="announcement">Desa masih tertidur…</p></div>
                    </div>
                </div>
            </section>
            <section id="vote-view" class="hidden max-w-4xl mx-auto w-full reveal">
                <div class="text-center mb-8">
                    <div class="text-5xl mb-4">⚖️</div>
                    <p class="phase-pill inline-block gold">HASIL PEMUNGUTAN SUARA</p>
                    <h2 class="display text-4xl sm:text-6xl mt-5">
                        Suara telah dijatuhkan.
                    </h2>
                    <p class="muted mt-3" id="vote-summary">
                        Menunggu suara warga desa...
                    </p>
                </div>

                <div class="panel rounded-3xl p-6 sm:p-10" id="vote-results">
                    <p class="muted text-center">Belum ada hasil voting.</p>
                </div>
            </section>
            <section id="winner-view" class="hidden text-center reveal py-10">
                <div class="text-7xl sm:text-9xl mb-7 pulse" id="winner-symbol">🏆</div><p class="phase-pill inline-block gold">THE END</p><h2 class="display text-5xl sm:text-7xl lg:text-8xl mt-7 gold" id="winner-title">VICTORY</h2><p class="text-lg sm:text-2xl muted mt-5" id="winner-subtitle">Permainan telah berakhir.</p><p class="text-xs uppercase tracking-[.35em] muted mt-14">The night remembers everything</p>
            </section>
        </main>
        <footer class="flex justify-between items-center gap-4 border-t border-white/10 pt-4 text-[10px] sm:text-xs uppercase tracking-[.2em] muted"><span>Werewolf · Live arena</span><span id="connection">Menyambungkan…</span></footer>
    </div>
    <div class="tools"><button class="tool" id="sound-toggle">♫ Aktifkan audio</button><button class="tool" id="fullscreen">⛶ Fullscreen</button></div>
</div>
@endsection


@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const stateUrl = @json(route('werewolf.admin.projector.state', $room->code));

    const $ = id => document.getElementById(id);

    let soundEnabled = false;
    let previousPhase = null;
    let lastEvent = null;
    let morningFadeTimer = null;
    let morningStopTimer = null;
    let fetching = false;

    // ==========================================
    // AUDIO
    // ==========================================

    const nightAmbience = new Audio("{{ asset('audio/night-ambience.mp3') }}");
    nightAmbience.loop = true;
    nightAmbience.volume = 0.35;

    const attackSound = new Audio("{{ asset('audio/werewolf-attack.mp3') }}");
    attackSound.volume = 0.85;

    const morningSound = new Audio("{{ asset('audio/kukuruyuk.mp3') }}");
    morningSound.volume = 0;

    function stopMorningSound() {
        clearInterval(morningFadeTimer);
        clearTimeout(morningStopTimer);

        morningSound.pause();
        morningSound.currentTime = 0;
        morningSound.volume = 0;
    }

    function playMorningTransition() {
        if (!soundEnabled) return;

        stopMorningSound();

        morningSound.currentTime = 0;
        morningSound.volume = 0;

        morningSound.play().then(() => {
            const duration = 5000;
            const fadeIn = 700;
            const fadeOut = 1200;
            const maxVolume = 0.85;
            const startedAt = Date.now();

            morningFadeTimer = setInterval(() => {
                const elapsed = Date.now() - startedAt;

                if (elapsed < fadeIn) {
                    morningSound.volume = maxVolume * elapsed / fadeIn;
                } else if (elapsed < duration - fadeOut) {
                    morningSound.volume = maxVolume;
                } else if (elapsed < duration) {
                    morningSound.volume =
                        maxVolume * (1 - (elapsed - (duration - fadeOut)) / fadeOut);
                } else {
                    stopMorningSound();
                }
            }, 40);

            morningStopTimer = setTimeout(stopMorningSound, duration);
        }).catch(error => console.warn('Morning audio:', error));
    }

    function syncPhaseAudio(phase) {
        if (!soundEnabled) {
            nightAmbience.pause();
            return;
        }

        if (phase === 'night') {
            if (nightAmbience.paused) {
                nightAmbience.play().catch(error => console.warn('Night audio:', error));
            }
        } else {
            nightAmbience.pause();
            nightAmbience.currentTime = 0;
        }
    }

    function playAttack() {
        if (!soundEnabled) return;

        attackSound.pause();
        attackSound.currentTime = 0;

        attackSound.play().catch(error => console.warn('Attack audio:', error));
    }

    function stopAllAudio() {
        stopMorningSound();

        [nightAmbience, attackSound].forEach(audio => {
            audio.pause();
            audio.currentTime = 0;
        });
    }

    // ==========================================
    // HELPER
    // ==========================================

    function fmt(seconds) {
        seconds = Math.max(0, Number(seconds) || 0);

        const minutes = Math.floor(seconds / 60);
        const remaining = seconds % 60;

        return `${String(minutes).padStart(2, '0')}:${String(remaining).padStart(2, '0')}`;
    }

    function escapeHtml(value) {
        return String(value ?? '').replace(/[&<>"']/g, char => ({
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;'
        })[char]);
    }

    function setText(id, value) {
        const element = $(id);
        if (element) element.textContent = value ?? '';
    }

    // ==========================================
    // DETEKSI FASE
    // ==========================================

    function detectPhases(d) {
        const phase = String(d.phase || '').toLowerCase();
        const label = String(d.phase_label || '').toLowerCase();

        const isVoting =
            phase.includes('voting') ||
            phase.includes('vote') ||
            phase.includes('pemilihan') ||
            phase.includes('pemungutan') ||
            label.includes('voting') ||
            label.includes('vote') ||
            label.includes('pemilihan') ||
            label.includes('pemungutan');

        const isDiscussion =
            phase.includes('discussion') ||
            phase.includes('discuss') ||
            phase.includes('diskusi') ||
            label.includes('discussion') ||
            label.includes('diskusi');

        const isFinished =
            phase.includes('finished') ||
            phase.includes('finish') ||
            phase.includes('ended') ||
            phase.includes('selesai');

        return {
            phase,
            isVoting,
            isDiscussion,
            isFinished,
            showTimer: isVoting || isDiscussion
        };
    }

    // ==========================================
    // RENDER PROJECTOR
    // ==========================================

    function render(d) {
        if (!d || !d.room || !d.timer || !d.players || !d.voting) {
            console.warn('Data projector tidak lengkap:', d);
            return;
        }

        const room = d.room;
        const detected = detectPhases(d);
        const phase = detected.phase;

        // Debug fase untuk memudahkan pemeriksaan
        console.log('Projector phase:', d.phase, '| Label:', d.phase_label);

        // ======================================
        // AUDIO TRANSISI MALAM KE PAGI
        // ======================================

        if (previousPhase === 'night' && (
            phase.includes('day') ||
            phase.includes('discussion') ||
            phase.includes('diskusi')
        )) {
            playMorningTransition();
        }

        previousPhase = phase;
        syncPhaseAudio(phase);

        // ======================================
        // INFORMASI RUANGAN
        // ======================================

        setText('room-name', room.name);
        setText('phase-label', d.phase_label || d.phase);
        setText('headline', d.headline || d.phase_label || d.phase);
        setText('subline', d.subline || '');

        // Pengumuman
        setText('announcement', room.announcement || '');

        // Jumlah malam
        setText('night-no', room.night ?? 0);

        // Jumlah pemain
        setText('alive', d.players.alive ?? 0);
        setText('total', d.players.total ?? 0);

        // ======================================
        // TIMER DISKUSI DAN VOTING SAJA
        // ======================================

        const showTimer = detected.showTimer;

        const clock = $('clock');
        const timerBar = $('timer-bar');
        const timerCaption = $('timer-caption');

        if (clock) clock.style.display = showTimer ? '' : 'none';
        if (timerBar) timerBar.style.display = showTimer ? '' : 'none';
        if (timerCaption) timerCaption.style.display = showTimer ? '' : 'none';

        if (showTimer) {
            const remaining = Number(d.timer.remaining ?? 0);

            setText('clock', fmt(remaining));
            setText('timer-caption', fmt(remaining) + ' tersisa');

            const duration = Math.max(1, Number(d.timer.duration ?? 60));
            const progress = Math.max(0, Math.min(100, remaining / duration * 100));

            if (timerBar) {
                timerBar.style.width = progress + '%';
            }
        }

        // ======================================
        // TAMPILAN LIVE, VOTING, WINNER
        // ======================================

        const voteView = $('vote-view');
        const liveView = $('live-view');
        const winnerView = $('winner-view');

        const voting = d.voting || {};

        const isVoting =
            detected.isVoting ||
            Boolean(voting.open);

        const isFinished =
            detected.isFinished ||
            Boolean(room.winner);

        if (voteView) {
            voteView.classList.toggle('hidden', !isVoting);
        }

        if (liveView) {
            liveView.classList.toggle('hidden', isVoting || isFinished);
        }

        if (winnerView) {
            winnerView.classList.toggle('hidden', !isFinished);
        }

        // ======================================
        // HASIL VOTING REAL-TIME
        // ======================================

        const results = voting.results || [];

        setText(
            'vote-summary',
            voting.open
                ? `Voting berlangsung · ${voting.count} suara masuk`
                : `Voting selesai · ${voting.count} suara masuk`
        );

        const resultsElement = $('vote-results');

        if (resultsElement) {
            if (results.length > 0) {
                const maxVotes = Math.max(
                    ...results.map(result => Number(result.votes || 0)),
                    1
                );

                resultsElement.innerHTML = results.map((result, index) => {
                    const votes = Number(result.votes || 0);
                    const percentage = (votes / maxVotes) * 100;

                    return `
                        <div class="vote-row">
                            <div>
                                <div class="flex items-center gap-3">
                                    <span class="gold">${index + 1}.</span>
                                    <strong>${escapeHtml(result.name)}</strong>
                                </div>

                                <div class="vote-track">
                                    <i style="width:${percentage}%"></i>
                                </div>
                            </div>

                            <strong class="gold">${votes} suara</strong>
                        </div>
                    `;
                }).join('');
            } else {
                resultsElement.innerHTML = `
                    <p class="muted text-center py-8">
                        ${voting.open
                            ? 'Menunggu suara pertama...'
                            : 'Belum ada hasil voting.'}
                    </p>
                `;
            }
        }

        // ======================================
        // PEMENANG
        // ======================================

        if (room.winner) {
            const winners = {
                village: {
                    symbol: '☀',
                    title: 'KEMENANGAN DESA',
                    subtitle: room.winner_label || 'Penduduk berhasil mengalahkan ancaman.'
                },
                werewolf: {
                    symbol: '🐺',
                    title: 'KEMENANGAN WEREWOLF',
                    subtitle: room.winner_label || 'Malam telah menjadi milik serigala.'
                },
                lovers: {
                    symbol: '♥',
                    title: 'KEMENANGAN LOVERS',
                    subtitle: room.winner_label || 'Cinta bertahan hingga akhir.'
                },
                jester: {
                    symbol: '🤡',
                    title: 'KEMENANGAN JESTER',
                    subtitle: room.winner_label || 'Jester berhasil mencapai tujuannya.'
                },
                serial_killer: {
                    symbol: '☠',
                    title: 'KEMENANGAN SERIAL KILLER',
                    subtitle: room.winner_label || 'Serial Killer menang.'
                }
            };

            const winner = winners[room.winner] || {
                symbol: '🏆',
                title: 'PERMAINAN SELESAI',
                subtitle: room.winner_label || ''
            };

            setText('winner-symbol', winner.symbol);
            setText('winner-title', winner.title);
            setText('winner-subtitle', winner.subtitle);
        }

        // ======================================
        // EVENT SERANGAN MALAM
        // ======================================

        if (d.event) {
            const eventKey = String(d.event.id);

            if (
                lastEvent !== null &&
                lastEvent !== eventKey &&
                String(d.event.type || '').startsWith('night_result:')
            ) {
                playAttack();
            }

            lastEvent = eventKey;
        }

        // ======================================
        // STATUS KONEKSI
        // ======================================

        const connection = $('connection');

        if (connection) {
            connection.textContent = 'Terhubung';
            connection.classList.remove('text-red-400');
        }
    }

    // ==========================================
    // FETCH DATA
    // ==========================================

    async function poll() {
        if (fetching) return;

        fetching = true;

        try {
            const response = await fetch(stateUrl, {
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                cache: 'no-store'
            });

            if (!response.ok) {
                throw new Error(`HTTP ${response.status}`);
            }

            const data = await response.json();
            render(data);

        } catch (error) {
            console.error('Projector error:', error);

            const connection = $('connection');

            if (connection) {
                connection.textContent = 'Koneksi terputus';
                connection.classList.add('text-red-400');
            }
        } finally {
            fetching = false;
        }
    }

    // ==========================================
    // TOMBOL AUDIO
    // ==========================================

    const soundToggle = $('sound-toggle');

    if (soundToggle) {
        soundToggle.addEventListener('click', () => {
            soundEnabled = !soundEnabled;

            soundToggle.textContent = soundEnabled
                ? '♫ Audio ON'
                : '♫ Audio OFF';

            soundToggle.setAttribute('aria-pressed', String(soundEnabled));

            if (soundEnabled) {
                syncPhaseAudio(previousPhase);
            } else {
                stopAllAudio();
            }
        });
    }

    // ==========================================
    // FULLSCREEN
    // ==========================================

    const fullscreenButton = $('fullscreen');

    if (fullscreenButton) {
        fullscreenButton.addEventListener('click', async () => {
            try {
                if (!document.fullscreenElement) {
                    await document.documentElement.requestFullscreen();
                } else {
                    await document.exitFullscreen();
                }
            } catch (error) {
                console.warn('Fullscreen:', error);
            }
        });
    }

    document.addEventListener('keydown', event => {
        if (event.key.toLowerCase() === 'f') {
            fullscreenButton?.click();
        }

        if (event.key.toLowerCase() === 'm') {
            soundToggle?.click();
        }
    });

    // ==========================================
    // MULAI
    // ==========================================

    poll();
    setInterval(poll, 1300);
});
</script>
@endpush
