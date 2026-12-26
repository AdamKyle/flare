<?php

namespace App\Game\Automation\Exploration\Middleware;

use App\Game\Automation\Values\AutomationType;
use App\Game\Messages\Events\ServerMessageEvent;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class IsCharacterExploring
{
    /**
     * Refuse the request while the character is exploring, telling the player to stop first.
     *
     * @param Request $request
     * @param Closure $next
     * @return Response
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! $this->isExploring()) {
            return $next($request);
        }

        if ($request->wantsJson()) {
            event(new ServerMessageEvent(auth()->user(), 'No. You\'re too busy. (Are you exploring? If so, stop. Then engage the action you want. You can still sell items from your inventory.)'));

            return response()->json([
                'message' => 'You are too busy to do that. You are currently exploring. You can still sell items from your inventory.',
            ], 422);
        }

        event(new ServerMessageEvent(auth()->user(), 'No. You\'re too busy. (Are you exploring? Stop exploring and attempt the action again. You can still sell items from your inventory.)'));

        return redirect()->route('game')->with('error', 'You are too busy to do that. You are currently exploring.');
    }

    /**
     * Determine whether the signed-in character has an exploration running.
     *
     * @return bool
     */
    private function isExploring(): bool
    {
        return auth()->user()->character->currentAutomations()
            ->where('type', AutomationType::EXPLORING->value)
            ->where('completed_at', '>', now())
            ->exists();
    }
}
