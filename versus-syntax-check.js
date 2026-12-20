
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
            mode: 'solo', currentPlayer: 0, players: [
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

            $('versus-setup').hidden = state.mode !== 'versus';
            $('versus-score').hidden = state.mode !== 'versus';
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
                        announce(`Turno de ${state.players[state.currentPlayer].name}`);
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
                const title = one.score === two.score ? '¡Es un empate!' : `¡Ganó ${one.score > two.score ? one.name : two.name}!`;
                $('stars').textContent = '🏆 ⚔️ 🏆';
                $('win-title').textContent = title;
                $('summary').textContent = `${one.name}: ${one.score} parejas · ${two.name}: ${two.score} parejas · ${state.moves} movimientos · ${fmt(state.seconds)}`;
                $('points').textContent = `${one.score} - ${two.score}`;
                $('save-form').hidden = true;
                $('save-msg').textContent = 'Partida versus finalizada';
                $('overlay').classList.add('open');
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
            document.querySelectorAll('[data-mode]').forEach((button) =>
                button.setAttribute('aria-pressed', String(button.dataset.mode === mode)));
            $('versus-setup').hidden = mode !== 'versus';
            $('versus-score').hidden = mode !== 'versus';
            document.querySelector('.levels[aria-label="Nivel"]').hidden = mode === 'versus';
            $('restart').textContent = mode === 'versus' ? '↻ Reiniciar partida' : '↻ Reiniciar';
            $('rank-level').textContent = mode === 'versus' ? 'Modo local · 2 jugadores' : `Nivel ${LEVELS[state.level].label}`;
            closeModal();
            newGame();
        }

        document.querySelectorAll('[data-mode]').forEach((button) => {
            button.addEventListener('click', () => setMode(button.dataset.mode));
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
            updateVersusHud();
            newGame();
            $('versus-setup').hidden = true;
            announce(`Comienza ${state.players[0].name}`);
        });

        document.querySelectorAll('.levels button').forEach((btn) => {
            btn.addEventListener('click', () => {
                document.querySelectorAll('.levels button').forEach((b) => b.setAttribute('aria-pressed', 'false'));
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
                    $('versus-setup').hidden = false;
                    announce('Elige los nombres y comienza una nueva partida versus.');
                }
            });
        });
        $('restart').addEventListener('click', () => {
            newGame();
            if (state.mode === 'versus') $('versus-setup').hidden = false;
        });
        $('play-again').addEventListener('click', () => {
            newGame();
            if (state.mode === 'versus') $('versus-setup').hidden = false;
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
    