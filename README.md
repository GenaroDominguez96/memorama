# Memorama 🐠🐒🦖🚀

Juego de memoria con 4 temas (Marino, Selva, Dinosaurios y Espacio), hecho con Laravel + Blade, sin dependencias de front (CSS y JS van dentro de la vista, no necesitas Vite ni npm).

## Qué incluye

- 4 temas: Marino 🐠, Selva 🐒, Dinosaurios 🦖 y Espacio 🚀, cada uno con sus cartas, colores y efecto de fondo. Se recuerda el último tema elegido
- 3 niveles (Fácil 6 parejas, Normal 8, Difícil 12)
- Cartas con giro 3D, animaciones de acierto/error y burbujas de celebración
- Cronómetro, contador de movimientos, barra de progreso y estrellas (1–3)
- Ranking top 10 por nivel guardado en base de datos
- Puntos calculados en el servidor (el cliente no los puede inventar), validación y `throttle` en el POST
- Accesible: navegable con teclado, anuncios para lector de pantalla, respeta `prefers-reduced-motion`
- Responsive

## Instalación

```bash
composer create-project laravel/laravel memorama
cd memorama
```

Copia los archivos de este paquete encima del proyecto, respetando las rutas:

```
routes/web.php
app/Http/Controllers/GameController.php
app/Models/Score.php
database/migrations/2026_10_22_000000_create_scores_table.php
resources/views/game.blade.php
```

Las instalaciones nuevas de Laravel usan SQLite por defecto, así que basta con:

```bash
php artisan migrate
php artisan serve
```

Abre http://localhost:8000 y a jugar.

## Fórmula de puntos

```
puntos = parejas × 100 − (movimientos extra × 15) − (segundos × 2)   (mínimo 10)
```

Se ajusta en `Score::calculatePoints()`. Si la cambias, cambia también `calcPoints` en la vista (esa solo sirve para mostrar el valor en el modal).

## Personalizar

- **Temas y cartas:** edita `GameController::THEMES`. Para agregar un tema nuevo copia uno existente y cambia `label`, `icon`, `back` (emoji del reverso), `subtitle`, `deck` (mínimo 12 emojis), `colors` y `particle` (`rise` = burbujas que suben, `fall` = emojis que caen, `twinkle` = estrellas). La vista lo toma solo, no hay que tocar el HTML.
- **Niveles:** edita `GameController::LEVELS`.
- **Colores:** dentro de `colors` de cada tema; se aplican como variables CSS.

El ranking es por nivel y compartido entre temas.
