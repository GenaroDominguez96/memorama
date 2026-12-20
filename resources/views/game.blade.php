<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Memorama Marino</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Fredoka:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        /* Valores por defecto (tema marino); JS los reemplaza con los del tema elegido */
        :root {
            --top: #1592a8;
            --mid: #0b4a6f;
            --deep: #06223a;
            --glow: rgba(120, 230, 255, .35);
            --accent: #ffd89b;
            --accent2: #ff7b6b;
            --accent2-shadow: var(--accent2-shadow);
            --back-a: #1aa6bd;
            --back-b: #1593aa;
            --front-a: #fffaf0;
            --front-b: #e8fbff;
            --modal-a: #0f5d82;
            --modal-b: #093a58;
            --p-a: rgba(255, 255, 255, .55);
            --p-b: rgba(255, 255, 255, .08);
            --back-icon: '🌊';
            --glass: rgba(255, 255, 255, .10);
            --glass-border: rgba(255, 255, 255, .22);
            --text: #f2fbff;
            --muted: #a9d6e5;
            --radius: 18px;
            --shadow: 0 10px 30px rgba(0, 20, 40, .35);
        }

        * { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            min-height: 100vh;
            font-family: 'Fredoka', system-ui, sans-serif;
            color: var(--text);
            background:
                radial-gradient(1200px 600px at 50% -10%, var(--glow), transparent 60%),
                linear-gradient(180deg, var(--top) 0%, var(--mid) 45%, var(--deep) 100%);
            background-attachment: fixed;
            overflow-x: hidden;
        }

        /* Burbujas decorativas de fondo */
        .bubbles { position: fixed; inset: 0; pointer-events: none; z-index: 0; overflow: hidden; }
        .bubble {
            position: absolute; bottom: -60px; border-radius: 50%;
            background: radial-gradient(circle at 30% 30%, var(--p-a), var(--p-b) 60%);
            border: 1px solid rgba(255,255,255,.25);
            animation: rise linear infinite;
        }
        @keyframes rise {
            0%   { transform: translate(0, 0); opacity: 0; }
            10%  { opacity: .8; }
            100% { transform: translate(var(--drift), -110vh); opacity: 0; }
        }

        .wrap {
            position: relative; z-index: 1;
            max-width: 1100px; margin: 0 auto; padding: 24px 16px 48px;
            display: grid; grid-template-columns: 1fr 300px; gap: 24px; align-items: start;
        }

        header { grid-column: 1 / -1; text-align: center; }
        header h1 {
            font-size: clamp(2rem, 5vw, 3.2rem); font-weight: 700; letter-spacing: .5px;
            text-shadow: 0 4px 0 rgba(0,0,0,.18);
        }
        header h1 span { color: var(--accent); }
        header p { color: var(--muted); margin-top: 4px; }

        .panel {
            background: var(--glass);
            border: 1px solid var(--glass-border);
            border-radius: var(--radius);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            box-shadow: var(--shadow);
        }

        /* Hojas que caen (selva) */
        .leaf {
            position: absolute; top: -40px; line-height: 1; opacity: 0;
            animation: fall linear infinite;
        }
        @keyframes fall {
            0%   { transform: translate(0, 0) rotate(0deg); opacity: 0; }
            10%  { opacity: .85; }
            100% { transform: translate(var(--drift), 115vh) rotate(var(--spin)); opacity: 0; }
        }

        /* Estrellas que parpadean (espacio) */
        .star {
            position: absolute; border-radius: 50%; background: #fff; box-shadow: 0 0 6px #fff;
            animation: twinkle ease-in-out infinite alternate;
        }
        @keyframes twinkle { from { opacity: .15; transform: scale(.6); } to { opacity: 1; transform: scale(1); } }

        /* Emojis del tema que suben al ganar */
        .pop-emoji { position: absolute; bottom: -50px; line-height: 1; animation: rise ease-out forwards; }

        /* Selector de tema */
        .themes {
            display: inline-flex; flex-wrap: wrap; justify-content: center; gap: 8px;
            margin-top: 16px; padding: 6px; border-radius: 999px;
        }
        .themes button {
            display: inline-flex; align-items: center; gap: 6px;
            border: 0; font: inherit; font-weight: 500; cursor: pointer;
            padding: 8px 16px; border-radius: 999px;
            background: transparent; color: var(--text); transition: background .2s, transform .15s;
        }
        .themes button span { font-size: 1.25rem; transition: transform .25s; }
        .themes button:hover { background: rgba(255, 255, 255, .12); }
        .themes button:hover span { transform: scale(1.2) rotate(-8deg); }
        .themes button[aria-pressed="true"] { background: var(--accent); color: var(--deep); font-weight: 600; }

        body.switching .board { animation: fadeSwap .35s ease; }
        @keyframes fadeSwap { from { opacity: 0; transform: scale(.98); } }

        /* Barra de estado */
        .hud {
            display: flex; flex-wrap: wrap; gap: 12px; align-items: center; justify-content: space-between;
            padding: 14px 16px; margin-bottom: 18px;
        }
        .stats { display: flex; gap: 10px; flex-wrap: wrap; }
        .stat {
            background: rgba(0,0,0,.18); border-radius: 12px; padding: 8px 14px; min-width: 92px; text-align: center;
        }
        .stat small { display: block; font-size: .72rem; color: var(--muted); text-transform: uppercase; letter-spacing: 1px; }
        .stat strong { font-size: 1.35rem; font-variant-numeric: tabular-nums; }

        .levels { display: flex; gap: 6px; background: rgba(0,0,0,.18); padding: 4px; border-radius: 12px; }
        .levels button {
            border: 0; background: transparent; color: var(--muted); font: inherit; font-weight: 500;
            padding: 8px 14px; border-radius: 9px; cursor: pointer; transition: .2s;
        }
        .levels button:hover { color: var(--text); }
        .levels button[aria-pressed="true"] { background: var(--accent); color: var(--deep); font-weight: 600; }

        .btn {
            border: 0; font: inherit; font-weight: 600; cursor: pointer;
            padding: 10px 18px; border-radius: 12px;
            background: var(--accent2); color: #fff;
            box-shadow: 0 4px 0 var(--accent2-shadow); transition: transform .1s, box-shadow .1s, filter .2s;
        }
        .btn:hover { filter: brightness(1.06); }
        .btn:active { transform: translateY(3px); box-shadow: 0 1px 0 var(--accent2-shadow); }
        .btn.ghost { background: rgba(255,255,255,.14); box-shadow: 0 4px 0 rgba(0,0,0,.2); }

        :focus-visible { outline: 3px solid var(--accent); outline-offset: 3px; }

        /* Progreso */
        .progress { height: 8px; background: rgba(0,0,0,.2); border-radius: 99px; overflow: hidden; margin-bottom: 18px; }
        .progress > div {
            height: 100%; width: 0%; border-radius: 99px;
            background: linear-gradient(90deg, var(--accent), var(--accent2));
            transition: width .4s ease;
        }

        /* Tablero */
        .board {
            display: grid; gap: 12px;
            grid-template-columns: repeat(var(--cols, 4), 1fr);
            perspective: 1000px;
        }
        .card {
            aspect-ratio: 3 / 4; position: relative; border: 0; background: none; cursor: pointer;
            transform-style: preserve-3d; transition: transform .5s cubic-bezier(.2,.8,.2,1);
            animation: dealIn .45s backwards;
        }
        @keyframes dealIn { from { opacity: 0; transform: translateY(20px) scale(.9); } }
        .card.flipped, .card.matched { transform: rotateY(180deg); }
        .card .face {
            position: absolute; inset: 0; border-radius: 16px; backface-visibility: hidden;
            display: grid; place-items: center; box-shadow: 0 6px 16px rgba(0,0,0,.25);
        }
        .card .back {
            background:
                radial-gradient(circle at 50% 40%, rgba(255,255,255,.25), transparent 55%),
                repeating-linear-gradient(45deg, var(--back-a) 0 10px, var(--back-b) 10px 20px);
            border: 2px solid rgba(255,255,255,.35);
        }
        .card .back::after { content: var(--back-icon); font-size: clamp(1.4rem, 4vw, 2rem); opacity: .9; }
        .card:hover:not(.flipped):not(.matched) .back { filter: brightness(1.12); transform: translateZ(1px) scale(1.02); }
        .card .front {
            background: linear-gradient(160deg, var(--front-a), var(--front-b));
            transform: rotateY(180deg);
            font-size: clamp(2rem, 6vw, 3.2rem);
            border: 2px solid #fff;
        }
        .card.matched .front {
            background: linear-gradient(160deg, var(--front-a), var(--accent));
            animation: pop .5s ease;
        }
        .card.wrong .front { animation: shake .4s ease; }
        @keyframes pop { 50% { transform: rotateY(180deg) scale(1.12); } }
        @keyframes shake {
            25% { transform: rotateY(180deg) translateX(-6px); }
            75% { transform: rotateY(180deg) translateX(6px); }
        }

        /* Ranking */
        aside { padding: 18px; position: sticky; top: 16px; }
        aside h2 { font-size: 1.2rem; margin-bottom: 4px; }
        aside .sub { color: var(--muted); font-size: .85rem; margin-bottom: 14px; }
        .ranking { list-style: none; display: grid; gap: 6px; counter-reset: r; }
        .ranking li {
            counter-increment: r; display: grid; grid-template-columns: 28px 1fr auto; gap: 8px; align-items: center;
            background: rgba(0,0,0,.16); padding: 8px 10px; border-radius: 10px; font-size: .95rem;
        }
        .ranking li::before { content: counter(r); font-weight: 700; color: var(--muted); text-align: center; }
        .ranking li:nth-child(1)::before { content: '🥇'; }
        .ranking li:nth-child(2)::before { content: '🥈'; }
        .ranking li:nth-child(3)::before { content: '🥉'; }
        .ranking li.me { outline: 2px solid var(--accent); }
        .ranking .name { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .ranking .pts { font-weight: 600; color: var(--accent); font-variant-numeric: tabular-nums; }
        .ranking .meta { grid-column: 2 / -1; font-size: .75rem; color: var(--muted); margin-top: -4px; }
        .empty { color: var(--muted); font-size: .9rem; text-align: center; padding: 18px 0; }

        /* Modal de victoria */
        .overlay {
            position: fixed; inset: 0; z-index: 10; display: grid; place-items: center; padding: 16px;
            background: rgba(3, 20, 35, .6); backdrop-filter: blur(4px);
            opacity: 0; pointer-events: none; transition: opacity .3s;
        }
        .overlay.open { opacity: 1; pointer-events: auto; }
        .modal {
            width: min(420px, 100%); padding: 28px 24px; text-align: center;
            background: linear-gradient(180deg, var(--modal-a), var(--modal-b));
            transform: translateY(20px) scale(.96); transition: transform .35s cubic-bezier(.2,.8,.2,1);
        }
        .overlay.open .modal { transform: none; }
        .modal .stars { font-size: 2.6rem; letter-spacing: 6px; margin-bottom: 6px; }
        .modal .stars span { display: inline-block; animation: starIn .4s backwards; }
        .modal .stars span.off { filter: grayscale(1) opacity(.35); }
        @keyframes starIn { from { transform: scale(0) rotate(-90deg); } }
        .modal h3 { font-size: 1.7rem; }
        .modal .summary { color: var(--muted); margin: 6px 0 18px; }
        .modal .points { font-size: 2.4rem; font-weight: 700; color: var(--accent); }
        .modal form { display: flex; gap: 8px; margin: 18px 0 8px; }
        .modal input {
            flex: 1; min-width: 0; font: inherit; padding: 10px 14px; border-radius: 12px;
            border: 2px solid rgba(255,255,255,.25); background: rgba(0,0,0,.2); color: var(--text);
        }
        .modal input::placeholder { color: var(--muted); }
        .modal .msg { min-height: 1.3em; font-size: .9rem; color: var(--accent); }
        .modal .actions { display: flex; gap: 8px; justify-content: center; margin-top: 10px; }

        [hidden] { display: none !important; }
        /* Primera pantalla del modo versus: solo selección de jugadores. */
        body.versus-setup-mode .game-controls,
        body.versus-setup-mode .progress,
        body.versus-setup-mode .board,
        body.versus-setup-mode aside,
        body.versus-setup-mode #versus-score { display: none !important; }
        #versus-setup label { display:flex; align-items:center; gap:6px; color:var(--muted); font-size:.9rem; }
        #versus-score .stat.active { outline:2px solid var(--accent); background:rgba(255,255,255,.16); }
        #versus-score .stat strong { font-size:1.15rem; }

        /* Aviso de turno a pantalla completa, con mensaje en un modal central */
        .turn-announcement {
            position: fixed; inset: 0; z-index: 10000;
            display: grid; place-items: center; padding: 24px;
            color: #fff; text-align: center;
            font-size: clamp(1.15rem, 2.6vw, 1.7rem);
            font-weight: 800; line-height: 1.35;
            white-space: pre-line;
            background: rgba(3, 20, 35, .78); backdrop-filter: blur(7px);
            opacity: 0; visibility: hidden; pointer-events: none;
            transition: opacity .25s ease, visibility .25s ease;
        }
        .turn-announcement::before {
            content: ''; position: absolute; z-index: -1;
            width: min(92vw, 560px); min-height: 190px;
            border-radius: 24px; border: 2px solid var(--accent);
            background: linear-gradient(160deg, var(--modal-a), var(--modal-b));
            box-shadow: 0 22px 65px rgba(0,0,0,.5), 0 0 28px var(--glow);
        }
        .turn-announcement.visible { opacity: 1; visibility: visible; }
        .turn-announcement.winner { font-size: clamp(1.2rem, 3vw, 1.8rem); }
        .turn-announcement.winner::before { min-height: 220px; border-color: var(--accent); }

        .sr-only { position: absolute; width: 1px; height: 1px; overflow: hidden; clip: rect(0 0 0 0); }

        @media (max-width: 860px) {
            .wrap { grid-template-columns: 1fr; }
            aside { position: static; }
        }
        @media (max-width: 520px) {
            .board { gap: 8px; }
            .board[data-level="dificil"] { --cols: 4 !important; }
            .stat { min-width: 76px; padding: 6px 10px; }
            .themes { display: grid; grid-template-columns: 1fr 1fr; gap: 4px; width: 100%; border-radius: 20px; }
            .themes button { justify-content: center; padding: 8px 10px; font-size: .9rem; border-radius: 14px; }
        }
        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after { animation: none !important; transition: none !important; }
            .bubbles { display: none; }
        }
    </style>
</head>
<body>
    <div class="bubbles" aria-hidden="true"></div>

    <main class="wrap">
        <header>
            <h1>Memorama <span id="theme-name">Marino</span></h1>
            <p id="theme-subtitle">Encuentra a todas las criaturas del mar</p>

            <nav class="panel themes" role="group" aria-label="Tema">
                @foreach ($themes as $key => $theme)
                    <button type="button" data-theme="{{ $key }}" aria-pressed="{{ $key === 'marino' ? 'true' : 'false' }}">
                        <span aria-hidden="true">{{ $theme['icon'] }}</span>{{ $theme['label'] }}
                    </button>
                @endforeach
            </nav>
        </header>

        <section>
            <div class="panel hud" style="margin-bottom:12px;justify-content:center">
                <div class="levels mode-selector" role="group" aria-label="Modo de juego">
                    <button type="button" data-mode="solo" aria-pressed="true">👤 Individual</button>
                    <button type="button" data-mode="versus" aria-pressed="false">⚔️ Versus</button>
                </div>
            </div>
            <div class="panel hud" id="versus-setup" hidden style="margin-bottom:12px;gap:12px;justify-content:center;flex-direction:column">
                <h2 style="width:100%;text-align:center">⚔️ ¿Quiénes van a jugar?</h2>
                <div style="display:flex;flex-wrap:wrap;gap:12px;justify-content:center">
                    <label>Jugador 1 <input id="player-one-name" maxlength="20" value="Jugador 1" style="font:inherit;padding:8px;border-radius:9px;max-width:150px"></label>
                    <label>Jugador 2 <input id="player-two-name" maxlength="20" value="Jugador 2" style="font:inherit;padding:8px;border-radius:9px;max-width:150px"></label>
                </div>
                <div style="display:flex;flex-direction:column;align-items:center;gap:8px">
                    <strong>Selecciona la dificultad</strong>
                    <div class="levels" role="group" aria-label="Dificultad Versus">
                        @foreach ($levels as $key => $level)
                            <button type="button" data-versus-level="{{ $key }}" aria-pressed="{{ $key === 'normal' ? 'true' : 'false' }}">{{ $level['label'] }}</button>
                        @endforeach
                    </div>
                </div>
                <button type="button" class="btn" id="start-versus">⚔️ Comenzar partida</button>
            </div>
            <div class="panel hud" id="versus-score" hidden style="justify-content:space-around">
                <div class="stat" id="player-one-card"><small id="player-one-label">Jugador 1</small><strong id="player-one-score">0</strong></div>
                <div class="stat"><small>Turno</small><strong id="turn-label">Jugador 1</strong></div>
                <div class="stat" id="player-two-card"><small id="player-two-label">Jugador 2</small><strong id="player-two-score">0</strong></div>
            </div>
            <div class="panel hud game-controls">
                <div class="levels" role="group" aria-label="Nivel">
                    @foreach ($levels as $key => $level)
                        <button type="button" data-level="{{ $key }}" aria-pressed="{{ $key === 'normal' ? 'true' : 'false' }}">
                            {{ $level['label'] }}
                        </button>
                    @endforeach
                </div>
                <div class="stats">
                    <div class="stat"><small>Tiempo</small><strong id="time">0:00</strong></div>
                    <div class="stat"><small>Movimientos</small><strong id="moves">0</strong></div>
                    <div class="stat"><small>Parejas</small><strong id="pairs">0/0</strong></div>
                </div>
                <button type="button" class="btn ghost" id="restart">↻ Reiniciar</button>
            </div>

            <div class="progress" aria-hidden="true"><div id="bar"></div></div>
            <div class="board" id="board" aria-label="Tablero de cartas"></div>
            <p class="sr-only" aria-live="polite" id="announcer"></p>
        </section>

        <aside class="panel">
            <h2>🏆 Mejores puntajes</h2>
            <p class="sub" id="rank-level">Nivel Normal</p>
            <ol class="ranking" id="ranking"></ol>
        </aside>
    </main>

    <div class="overlay" id="overlay" role="dialog" aria-modal="true" aria-labelledby="win-title">
        <div class="panel modal">
            <div class="stars" id="stars"></div>
            <h3 id="win-title">¡Lo lograste!</h3>
            <p class="summary" id="summary"></p>
            <div class="points" id="points">0</div>
            <small style="color:var(--muted)">puntos</small>

            <form id="save-form">
                <label for="player" class="sr-only">Tu nombre</label>
                <input id="player" name="player" maxlength="20" minlength="2" placeholder="Tu nombre" required autocomplete="nickname">
                <button class="btn" type="submit">Guardar</button>
            </form>
            <p class="msg" id="save-msg" aria-live="polite"></p>

            <div class="actions">
                <button type="button" class="btn ghost" id="play-again">Jugar otra vez</button>
            </div>
        </div>
    </div>

    <div class="turn-announcement" id="turn-announcement" role="status" aria-live="assertive"></div>

    <script>
        const LEVELS = @json($levels);
        const THEMES = @json($themes);
        const INITIAL_SCORES = @json($scores);
        const CSRF = document.querySelector('meta[name="csrf-token"]').content;
        const ROUTES = { scores: @json(route('scores.index')), store: @json(route('scores.store')) };

        const $ = (id) => document.getElementById(id);
        const board = $('board');

        const state = {
            level: 'normal', theme: 'marino', first: null, lock: false,
            moves: 0, matched: 0, seconds: 0, timer: null, started: false, saved: false,
            mode: 'solo', versusStarted: false, currentPlayer: 0, players: [
                { name: 'Jugador 1', score: 0 },
                { name: 'Jugador 2', score: 0 },
            ],
        };

        // ---------- Utilidades ----------
        const shuffle = (arr) => {
            const a = [...arr];
            for (let i = a.length - 1; i > 0; i--) {
                const j = Math.floor(Math.random() * (i + 1));
                [a[i], a[j]] = [a[j], a[i]];
            }
            return a;
        };
        const fmt = (s) => `${Math.floor(s / 60)}:${String(s % 60).padStart(2, '0')}`;
        const announce = (text) => { $('announcer').textContent = text; };
        let announcementTimer = null;
        const showTurnAnnouncement = (text, winner = false) => {
            const notice = $('turn-announcement');
            if (!notice) {
                announce(text);
                return;
            }
            clearTimeout(announcementTimer);
            notice.textContent = text;
            notice.classList.toggle('winner', winner);
            notice.classList.add('visible');
            // Refuerzo inline: evita que reglas de otros estilos impidan mostrar el aviso.
            Object.assign(notice.style, {
                display: 'grid',
                position: 'fixed',
                inset: '0',
                zIndex: '2147483647',
                opacity: '1',
                visibility: 'visible',
                pointerEvents: 'none'
            });
            announce(text);
            announcementTimer = setTimeout(() => {
                notice.classList.remove('visible', 'winner');
                notice.style.opacity = '0';
                notice.style.visibility = 'hidden';
            }, winner ? 2500 : 1500);
        };
        const escapeHtml = (str) => String(str).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

        // Mismo cálculo que Score::calculatePoints, solo para mostrarlo; el servidor es la fuente de verdad.
        const calcPoints = (level, moves, seconds) => {
            const pairs = LEVELS[level].pairs;
            return Math.max(10, pairs * 100 - Math.max(0, moves - pairs) * 15 - seconds * 2);
        };
        const calcStars = (level, moves) => {
            const pairs = LEVELS[level].pairs;
            if (moves <= pairs * 1.5) return 3;
            if (moves <= pairs * 2.2) return 2;
            return 1;
        };

        // ---------- Juego ----------
        function newGame() {
            clearInterval(state.timer);
            Object.assign(state, { first: null, lock: false, moves: 0, matched: 0, seconds: 0, started: false, saved: false, currentPlayer: 0 });
            state.players.forEach((player) => { player.score = 0; });
            updateVersusHud();

            $('versus-setup').hidden = state.mode !== 'versus' || state.versusStarted;
            $('versus-score').hidden = state.mode !== 'versus' || !state.versusStarted;
            const { pairs, cols } = LEVELS[state.level];
            const symbols = shuffle(THEMES[state.theme].deck).slice(0, pairs);
            const cards = shuffle([...symbols, ...symbols]);

            board.style.setProperty('--cols', cols);
            board.dataset.level = state.level;
            board.innerHTML = '';

            cards.forEach((symbol, i) => {
                const card = document.createElement('button');
                card.type = 'button';
                card.className = 'card';
                card.dataset.symbol = symbol;
                card.style.animationDelay = `${i * 25}ms`;
                card.setAttribute('aria-label', `Carta ${i + 1}, boca abajo`);
                card.innerHTML = `<span class="face back"></span><span class="face front">${symbol}</span>`;
                card.addEventListener('click', () => flip(card, i));
                board.appendChild(card);
            });

            updateHud();
            closeModal();
        }

        function startTimer() {
            state.started = true;
            state.timer = setInterval(() => { state.seconds++; $('time').textContent = fmt(state.seconds); }, 1000);
        }

        function flip(card, index) {
            if (state.lock || $('overlay').classList.contains('open') || card === state.first || card.classList.contains('matched') || card.classList.contains('flipped')) return;
            if (!state.started) startTimer();

            card.classList.add('flipped');
            card.setAttribute('aria-label', `Carta ${index + 1}, ${card.dataset.symbol}`);

            if (!state.first) { state.first = card; return; }

            state.moves++;
            const a = state.first, b = card;
            state.first = null;

            if (a.dataset.symbol === b.dataset.symbol) {
                [a, b].forEach((c) => { c.classList.add('matched'); c.disabled = true; });
                state.matched++;
                if (state.mode === 'versus') state.players[state.currentPlayer].score++;
                announce(state.mode === 'versus'
                    ? `¡Pareja para ${state.players[state.currentPlayer].name}! Conserva el turno.`
                    : `¡Pareja encontrada! ${a.dataset.symbol}`);
                updateHud();
                updateVersusHud();
                if (state.matched === LEVELS[state.level].pairs) setTimeout(win, 600);
            } else {
                state.lock = true;
                announce('No coinciden');
                setTimeout(() => [a, b].forEach((c) => c.classList.add('wrong')), 450);
                setTimeout(() => {
                    [a, b].forEach((c) => {
                        c.classList.remove('flipped', 'wrong');
                        c.setAttribute('aria-label', c.getAttribute('aria-label').replace(/,.*$/, ', boca abajo'));
                    });
                    state.lock = false;
                    if (state.mode === 'versus') {
                        state.currentPlayer = state.currentPlayer === 0 ? 1 : 0;
                        updateVersusHud();
                        showTurnAnnouncement(`¡Es el turno de ${state.players[state.currentPlayer].name}!`);
                    }
                }, 1100);
                updateHud();
            }
        }

        function updateVersusHud() {
            const active = state.players[state.currentPlayer];
            $('player-one-label').textContent = state.players[0].name;
            $('player-two-label').textContent = state.players[1].name;
            $('player-one-score').textContent = state.players[0].score;
            $('player-two-score').textContent = state.players[1].score;
            $('turn-label').textContent = active.name;
            $('player-one-card').classList.toggle('active', state.currentPlayer === 0);
            $('player-two-card').classList.toggle('active', state.currentPlayer === 1);
        }

        function updateHud() {
            const total = LEVELS[state.level].pairs;
            $('moves').textContent = state.moves;
            $('pairs').textContent = `${state.matched}/${total}`;
            $('time').textContent = fmt(state.seconds);
            $('bar').style.width = `${(state.matched / total) * 100}%`;
        }

        // ---------- Victoria ----------
        function win() {
            clearInterval(state.timer);
            if (state.mode === 'versus') {
                const [one, two] = state.players;
                const title = one.score === two.score ? '¡Es un empate!' : `🏆 ¡Ganó ${one.score > two.score ? one.name : two.name}!`;
                $('stars').textContent = '🏆 ⚔️ 🏆';
                $('win-title').textContent = title;
                $('summary').textContent = `${one.name}: ${one.score} parejas · ${two.name}: ${two.score} parejas · ${state.moves} movimientos · ${fmt(state.seconds)}`;
                $('points').textContent = `${one.score} - ${two.score}`;
                $('save-form').hidden = true;
                $('save-msg').textContent = 'Partida versus finalizada';
                $('overlay').classList.add('open');
                showTurnAnnouncement(title, true);
                burst();
                return;
            }
            $('win-title').textContent = '¡Lo lograste!';
            const stars = calcStars(state.level, state.moves);
            $('stars').innerHTML = [1, 2, 3]
                .map((n) => `<span class="${n <= stars ? '' : 'off'}" style="animation-delay:${n * 150}ms">⭐</span>`)
                .join('');
            $('summary').textContent = `${state.moves} movimientos en ${fmt(state.seconds)} · Nivel ${LEVELS[state.level].label}`;
            $('points').textContent = calcPoints(state.level, state.moves, state.seconds);
            $('save-msg').textContent = '';
            $('save-form').hidden = false;

            try { $('player').value = localStorage.getItem('memorama_player') || ''; } catch (e) {}

            $('overlay').classList.add('open');
            setTimeout(() => $('player').focus(), 350);
            burst();
        }

        function closeModal() { $('overlay').classList.remove('open'); }

        $('save-form').addEventListener('submit', async (e) => {
            e.preventDefault();
            if (state.saved) return;
            const player = $('player').value.trim();
            const btn = e.submitter;
            btn.disabled = true;
            $('save-msg').textContent = 'Guardando…';

            try {
                const res = await fetch(ROUTES.store, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF },
                    body: JSON.stringify({ player, level: state.level, moves: state.moves, seconds: state.seconds }),
                });
                const data = await res.json();
                if (!res.ok) throw new Error(data.message || 'No se pudo guardar');

                state.saved = true;
                try { localStorage.setItem('memorama_player', player); } catch (e) {}
                $('save-msg').textContent = `¡Guardado! Quedaste en el lugar #${data.rank}`;
                $('save-form').hidden = true;
                renderRanking(data.top, player);
            } catch (err) {
                $('save-msg').textContent = err.message;
            } finally {
                btn.disabled = false;
            }
        });

        // ---------- Ranking ----------
        function renderRanking(list, highlight = null) {
            $('rank-level').textContent = state.mode === 'versus' ? 'Modo local · 2 jugadores' : `Nivel ${LEVELS[state.level].label}`;
            if (!list.length) {
                $('ranking').innerHTML = '<p class="empty">Aún no hay puntajes.<br>¡Sé el primero! 🐠</p>';
                return;
            }
            $('ranking').innerHTML = list.map((s) => `
                <li class="${s.player === highlight ? 'me' : ''}">
                    <span class="name">${escapeHtml(s.player)}</span>
                    <span class="pts">${s.points}</span>
                    <span class="meta">${s.moves} mov · ${fmt(s.seconds)}</span>
                </li>`).join('');
        }

        async function loadRanking() {
            try {
                const res = await fetch(`${ROUTES.scores}?level=${state.level}`, { headers: { Accept: 'application/json' } });
                renderRanking(await res.json());
            } catch (e) { renderRanking([]); }
        }

        // ---------- Temas y efectos ----------
        const layer = document.querySelector('.bubbles');
        const rand = (min, max) => min + Math.random() * (max - min);

        function makeParticle(theme, opts = {}) {
            const { mode, emoji } = theme.particle;
            const el = document.createElement('span');

            if (mode === 'twinkle') {
                const size = rand(1, 3.5);
                el.className = 'star';
                Object.assign(el.style, {
                    width: `${size}px`, height: `${size}px`,
                    top: `${rand(0, 100)}%`, left: `${rand(0, 100)}%`,
                    animationDuration: `${rand(1.2, 3.5)}s`, animationDelay: `${rand(0, 3)}s`,
                });
            } else if (mode === 'fall') {
                el.className = 'leaf';
                el.textContent = emoji[Math.floor(Math.random() * emoji.length)];
                Object.assign(el.style, {
                    left: `${rand(0, 100)}%`, fontSize: `${rand(14, 30)}px`,
                    animationDuration: `${rand(9, 18)}s`, animationDelay: `${rand(0, 12)}s`,
                });
                el.style.setProperty('--spin', `${rand(-360, 360)}deg`);
            } else {
                // rise: burbujas (marino) o chispas (dinosaurios, más pequeñas)
                const small = state.theme === 'dinosaurios';
                const size = small ? rand(3, 9) : rand(8, 36);
                el.className = 'bubble';
                Object.assign(el.style, {
                    width: `${size}px`, height: `${size}px`, left: `${rand(0, 100)}%`,
                    animationDuration: `${small ? rand(6, 12) : rand(8, 18)}s`, animationDelay: `${rand(0, 10)}s`,
                });
                if (small) el.style.border = '0';
            }
            el.style.setProperty('--drift', `${rand(-60, 60)}px`);
            layer.appendChild(el);
            return el;
        }

        function renderBackground(theme) {
            layer.innerHTML = '';
            const count = theme.particle.mode === 'twinkle' ? 90 : theme.particle.mode === 'fall' ? 16 : 20;
            for (let i = 0; i < count; i++) makeParticle(theme);
        }

        function applyTheme(key, { animate = true } = {}) {
            if (!THEMES[key]) key = 'marino';
            const theme = THEMES[key];
            state.theme = key;

            const root = document.documentElement.style;
            Object.entries(theme.colors).forEach(([name, value]) => root.setProperty(`--${name}`, value));
            root.setProperty('--back-icon', `"${theme.back}"`);

            $('theme-name').textContent = theme.label;
            $('theme-subtitle').textContent = theme.subtitle;
            document.title = `Memorama ${theme.label}`;
            document.querySelectorAll('.themes button').forEach((b) =>
                b.setAttribute('aria-pressed', String(b.dataset.theme === key)));

            try { localStorage.setItem('memorama_theme', key); } catch (e) {}

            renderBackground(theme);
            if (animate) {
                document.body.classList.remove('switching');
                void document.body.offsetWidth; // reinicia la animación
                document.body.classList.add('switching');
            }
        }

        // Al ganar, suben los emojis del tema
        function burst() {
            const deck = THEMES[state.theme].deck;
            for (let i = 0; i < 36; i++) {
                const el = document.createElement('span');
                el.className = 'pop-emoji';
                el.textContent = deck[Math.floor(Math.random() * deck.length)];
                Object.assign(el.style, {
                    left: `${rand(0, 100)}%`, fontSize: `${rand(20, 42)}px`,
                    animationDuration: `${rand(2.5, 4.5)}s`, animationDelay: `${rand(0, .8)}s`,
                });
                el.style.setProperty('--drift', `${rand(-80, 80)}px`);
                layer.appendChild(el);
                setTimeout(() => el.remove(), 5500);
            }
        }

        // ---------- Eventos ----------
        function setMode(mode) {
            state.mode = mode;
            state.versusStarted = false;
            document.body.classList.toggle('versus-setup-mode', mode === 'versus');
            document.querySelectorAll('[data-mode]').forEach((button) =>
                button.setAttribute('aria-pressed', String(button.dataset.mode === mode)));
            $('versus-setup').hidden = mode !== 'versus';
            $('versus-score').hidden = mode !== 'versus';
            document.querySelector('.levels[aria-label="Nivel"]').hidden = mode === 'versus';
            $('restart').textContent = mode === 'versus' ? '↻ Reiniciar partida' : '↻ Reiniciar';
            $('rank-level').textContent = mode === 'versus' ? `Modo Versus · Nivel ${LEVELS[state.level].label}` : `Nivel ${LEVELS[state.level].label}`;
            closeModal();
            newGame();
        }

        document.querySelectorAll('[data-mode]').forEach((button) => {
            button.addEventListener('click', () => setMode(button.dataset.mode));
        });
        document.querySelectorAll('[data-versus-level]').forEach((btn) => {
            btn.addEventListener('click', () => {
                document.querySelectorAll('[data-versus-level]').forEach((b) => b.setAttribute('aria-pressed', 'false'));
                btn.setAttribute('aria-pressed', 'true');
                state.level = btn.dataset.versusLevel;
                $('rank-level').textContent = `Modo Versus · Nivel ${LEVELS[state.level].label}`;
            });
        });

        $('start-versus').addEventListener('click', () => {
            const nameOne = $('player-one-name').value.trim() || 'Jugador 1';
            const nameTwo = $('player-two-name').value.trim() || 'Jugador 2';
            if (nameOne.toLocaleLowerCase() === nameTwo.toLocaleLowerCase()) {
                announce('Escribe nombres diferentes para cada jugador.');
                $('player-two-name').focus();
                return;
            }
            state.players = [{ name: nameOne.slice(0, 20), score: 0 }, { name: nameTwo.slice(0, 20), score: 0 }];
            state.versusStarted = true;
            document.body.classList.remove('versus-setup-mode');
            updateVersusHud();
            newGame();
            // Aviso inicial con el mismo formato visual que los avisos de cambio de turno.
            showTurnAnnouncement(`¡Comienza la partida!\nEmpieza ${state.players[0].name}.`);
        });

        document.querySelectorAll('[data-level]').forEach((btn) => {
            btn.addEventListener('click', () => {
                document.querySelectorAll('[data-level]').forEach((b) => b.setAttribute('aria-pressed', 'false'));
                btn.setAttribute('aria-pressed', 'true');
                state.level = btn.dataset.level;
                newGame();
                if (state.mode === 'versus') $('versus-setup').hidden = false;
                loadRanking();
            });
        });
        document.querySelectorAll('.themes button').forEach((btn) => {
            btn.addEventListener('click', () => {
                if (btn.dataset.theme === state.theme) return;
                applyTheme(btn.dataset.theme);
                announce(`Tema ${THEMES[state.theme].label}`);
                newGame();
                if (state.mode === 'versus') {
                    state.versusStarted = false;
                    document.body.classList.add('versus-setup-mode');
                    $('versus-setup').hidden = false;
                    $('versus-score').hidden = true;
                    announce('Elige quiénes van a jugar y comienza la partida.');
                }
            });
        });
        $('restart').addEventListener('click', () => {
            if (state.mode === 'versus') {
                state.versusStarted = false;
                document.body.classList.add('versus-setup-mode');
            }
            newGame();
        });
        $('play-again').addEventListener('click', () => {
            if (state.mode === 'versus') state.versusStarted = false;
            newGame();
        });
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && $('overlay').classList.contains('open')) closeModal();
        });

        // ---------- Inicio ----------
        let savedTheme = 'marino';
        try { savedTheme = localStorage.getItem('memorama_theme') || 'marino'; } catch (e) {}
        applyTheme(savedTheme, { animate: false });
        renderRanking(INITIAL_SCORES);
        newGame();
        setMode('solo');
    </script>
</body>
</html>
