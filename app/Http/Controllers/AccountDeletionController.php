<?php

namespace App\Http\Controllers;

use App\Flare\Jobs\AccountDeletionJob;
use App\Flare\Models\User;
use App\Game\Character\Services\CharacterDeletion;
use App\Http\Request\ResetAccountRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;

class AccountDeletionController extends Controller
{
    /**
     * @param CharacterDeletion $characterDeletion
     */
    public function __construct(private readonly CharacterDeletion $characterDeletion) {}

    /**
     * Mark the player's own account for deletion, log them out and queue the deletion.
     *
     * @param User $user
     * @return RedirectResponse
     */
    public function deleteAccount(User $user): RedirectResponse
    {
        if ($this->isAnotherUser($user)) {
            return redirect()->back()->with('error', 'You cannot do that.');
        }

        $user->update(['will_be_deleted' => true]);

        Auth::logout();

        AccountDeletionJob::dispatch($user, true)->delay(now()->addMinutes(1))->onConnection('long_running');

        return redirect()->to('/')->with('success', 'Account deletion underway. You will receive one last email when it\'s done.');
    }

    /**
     * Re-roll the player's own character into the chosen race and class, keeping the current ones when none is chosen.
     *
     * @param ResetAccountRequest $request
     * @param User $user
     * @return RedirectResponse
     */
    public function resetAccount(ResetAccountRequest $request, User $user): RedirectResponse
    {
        if ($this->isAnotherUser($user)) {
            return redirect()->back()->with('error', 'You cannot do that.');
        }

        $character = $user->character;

        if (is_null($character)) {
            return redirect()->back()->with('error', 'You have no character to reset.');
        }

        $this->characterDeletion->deleteCharacterFromUser($character, [
            'race_id' => $request->race ?? $character->race->id,
            'class_id' => $request->class ?? $character->class->id,
            'name' => $character->name,
            'guide' => true,
        ]);

        return response()->redirectToRoute('game')->with('success', 'Character has been re-rolled!');
    }

    /**
     * Check whether the logged-in player is someone other than the given user.
     *
     * @param User $user
     * @return bool
     */
    private function isAnotherUser(User $user): bool
    {
        return Auth::id() !== $user->id;
    }
}
