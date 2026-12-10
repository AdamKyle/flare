<?php

namespace App\Game\Core\Middleware;

use App\Game\Core\Events\CharacterProgressChanged;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class DispatchCharacterProgressChanged
{
    /**
     * Pass the request to the next middleware unchanged.
     *
     * @param Request $request
     * @param Closure $next
     * @return Response
     */
    public function handle(Request $request, Closure $next): Response
    {
        return $next($request);
    }

    /**
     * Report that the player's Character may have progressed after a completed player request.
     *
     * @param Request $request
     * @param Response $response
     * @return void
     */
    public function terminate(Request $request, Response $response): void
    {
        if ($request->isMethodSafe()) {
            return;
        }

        if (! $response->isSuccessful() && ! $response->isRedirection()) {
            return;
        }

        if ($request->is('api/game-heart-beat', 'broadcasting/auth')) {
            return;
        }

        $character = $request->user()?->character;

        if (is_null($character)) {
            return;
        }

        CharacterProgressChanged::dispatch($character->id, $character->user_id);
    }
}
