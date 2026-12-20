<?php

namespace App\Http\Controllers;

use App\Models\Score;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class GameController extends Controller
{
    /** Configuración de cada nivel: número de parejas y columnas del tablero. */
    public const LEVELS = [
        'facil'   => ['label' => 'Fácil',   'pairs' => 6,  'cols' => 4],
        'normal'  => ['label' => 'Normal',  'pairs' => 8,  'cols' => 4],
        'dificil' => ['label' => 'Difícil', 'pairs' => 12, 'cols' => 6],
    ];

    /**
     * Temas visuales. Cada uno necesita al menos 12 emojis (las parejas del nivel Difícil).
     * - particle: efecto de fondo (rise = sube, fall = cae, twinkle = parpadea)
     * - colors: se aplican como variables CSS en :root
     */
    public const THEMES = [
        'marino' => [
            'label'    => 'Marino',
            'icon'     => '🐠',
            'back'     => '🌊',
            'subtitle' => 'Encuentra a todas las criaturas del mar',
            'particle' => ['mode' => 'rise', 'emoji' => null],
            'deck'     => ['🐟', '🐠', '🐡', '🦈', '🐙', '🦀', '🦞', '🐚', '🐬', '🐳', '🦑', '🪼', '🐢', '🦐', '🐋', '🪸'],
            'colors'   => [
                'top' => '#1592a8', 'mid' => '#0b4a6f', 'deep' => '#06223a', 'glow' => 'rgba(120,230,255,.35)',
                'accent' => '#ffd89b', 'accent2' => '#ff7b6b', 'accent2-shadow' => '#c9584b',
                'back-a' => '#1aa6bd', 'back-b' => '#1593aa', 'front-a' => '#fffaf0', 'front-b' => '#e8fbff',
                'modal-a' => '#0f5d82', 'modal-b' => '#093a58', 'muted' => '#a9d6e5',
                'p-a' => 'rgba(255,255,255,.55)', 'p-b' => 'rgba(255,255,255,.08)',
            ],
        ],
        'selva' => [
            'label'    => 'Selva',
            'icon'     => '🐒',
            'back'     => '🌿',
            'subtitle' => 'Explora la jungla y empareja a sus habitantes',
            'particle' => ['mode' => 'fall', 'emoji' => ['🍃', '🌿', '🍂']],
            'deck'     => ['🐒', '🦜', '🐍', '🐆', '🦥', '🐸', '🦋', '🐊', '🦎', '🐘', '🦍', '🌺', '🍌', '🐅', '🦩', '🌴'],
            'colors'   => [
                'top' => '#3fa34d', 'mid' => '#1e6b34', 'deep' => '#0c2e18', 'glow' => 'rgba(200,255,140,.30)',
                'accent' => '#f9e04b', 'accent2' => '#ff8c42', 'accent2-shadow' => '#c4652a',
                'back-a' => '#2f8f45', 'back-b' => '#277a3a', 'front-a' => '#fbfff0', 'front-b' => '#e6f7d9',
                'modal-a' => '#23733a', 'modal-b' => '#11401f', 'muted' => '#b9dfb4',
                'p-a' => 'rgba(255,255,255,.5)', 'p-b' => 'rgba(255,255,255,.08)',
            ],
        ],
        'dinosaurios' => [
            'label'    => 'Dinosaurios',
            'icon'     => '🦖',
            'back'     => '🦴',
            'subtitle' => 'Viaja a la prehistoria antes de que caiga el meteorito',
            'particle' => ['mode' => 'rise', 'emoji' => null],
            'deck'     => ['🦕', '🦖', '🥚', '🌋', '🦴', '🐊', '🦎', '🐢', '🌿', '🪨', '☄️', '🐉', '🦤', '🐲', '🦣', '🪺'],
            'colors'   => [
                'top' => '#c9783a', 'mid' => '#7a3b1d', 'deep' => '#2b140c', 'glow' => 'rgba(255,190,120,.35)',
                'accent' => '#ffcf5c', 'accent2' => '#e2483d', 'accent2-shadow' => '#a8302a',
                'back-a' => '#a35a2b', 'back-b' => '#8f4d24', 'front-a' => '#fff8ec', 'front-b' => '#f6e6cf',
                'modal-a' => '#8a4422', 'modal-b' => '#3d1b0e', 'muted' => '#e6c3a5',
                'p-a' => 'rgba(255,210,130,.95)', 'p-b' => 'rgba(255,90,40,.15)',
            ],
        ],
        'espacio' => [
            'label'    => 'Espacio',
            'icon'     => '🚀',
            'back'     => '✨',
            'subtitle' => 'Recorre la galaxia y encuentra cada pareja',
            'particle' => ['mode' => 'twinkle', 'emoji' => null],
            'deck'     => ['🚀', '🪐', '🌙', '⭐', '☄️', '👽', '🛸', '🌍', '☀️', '🌌', '🛰️', '👨‍🚀', '🔭', '🌠', '🌑', '🌎'],
            'colors'   => [
                'top' => '#2b2a6b', 'mid' => '#141238', 'deep' => '#05040f', 'glow' => 'rgba(170,140,255,.35)',
                'accent' => '#ffe46b', 'accent2' => '#8a6bff', 'accent2-shadow' => '#5d43c9',
                'back-a' => '#3b2f8f', 'back-b' => '#2f2575', 'front-a' => '#f7f5ff', 'front-b' => '#e4e0ff',
                'modal-a' => '#2b2470', 'modal-b' => '#120f33', 'muted' => '#b9b3e8',
                'p-a' => 'rgba(255,255,255,.9)', 'p-b' => 'rgba(255,255,255,.1)',
            ],
        ],
    ];

    public function index(): View
    {
        return view('game', [
            'levels' => self::LEVELS,
            'themes' => self::THEMES,
            'scores' => $this->topScores(),
        ]);
    }

    public function scores(Request $request): JsonResponse
    {
        $level = $request->query('level', 'normal');

        return response()->json($this->topScores($level));
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'player'  => ['required', 'string', 'min:2', 'max:20'],
            'level'   => ['required', 'in:' . implode(',', array_keys(self::LEVELS))],
            'moves'   => ['required', 'integer', 'min:1', 'max:999'],
            'seconds' => ['required', 'integer', 'min:1', 'max:5999'],
        ]);

        // Mínimo de movimientos posibles = número de parejas; evita puntajes imposibles.
        abort_if($data['moves'] < self::LEVELS[$data['level']]['pairs'], 422, 'Puntaje inválido');

        $data['player'] = strip_tags(trim($data['player']));
        $data['points'] = Score::calculatePoints($data['level'], $data['moves'], $data['seconds']);

        $score = Score::create($data);

        return response()->json([
            'score' => $score,
            'rank'  => Score::where('level', $score->level)->where('points', '>', $score->points)->count() + 1,
            'top'   => $this->topScores($score->level),
        ], 201);
    }

    private function topScores(string $level = 'normal'): array
    {
        return Score::where('level', $level)
            ->orderByDesc('points')
            ->orderBy('seconds')
            ->limit(10)
            ->get(['player', 'moves', 'seconds', 'points', 'created_at'])
            ->toArray();
    }
}
