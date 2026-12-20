<?php

namespace App\Models;

use App\Http\Controllers\GameController;
use Illuminate\Database\Eloquent\Model;

class Score extends Model
{
    protected $fillable = ['player', 'level', 'moves', 'seconds', 'points'];

    protected $casts = [
        'moves'   => 'integer',
        'seconds' => 'integer',
        'points'  => 'integer',
    ];

    /**
     * Puntos = base por nivel, menos penalización por movimientos extra y tiempo.
     * Se calcula en el servidor para que el cliente no pueda inventarlos.
     */
    public static function calculatePoints(string $level, int $moves, int $seconds): int
    {
        $pairs = GameController::LEVELS[$level]['pairs'];
        $base = $pairs * 100;
        $extraMoves = max(0, $moves - $pairs);

        return max(10, $base - ($extraMoves * 15) - ($seconds * 2));
    }
}
