<?php

namespace App\Http\Controllers;

use App\Flare\Jobs\AccountDeletionJob;
use App\Flare\Models\User;
use App\Game\Character\Services\CharacterDeletion;
use App\Http\Request\ResetAccountRequest;

class AccountDeletionController extends Controller
{
    public function deleteAccount(User $user)
    {
        if (auth()->user()->id !== $user->id) {
            return redirect()->back()->with('error', 'You cannot do that.');
        }

        $user->update(['will_be_deleted' => true]);

        \Auth::logout();

        AccountDeletionJob::dispatch($user, true)->delay(now()->addMinutes(1))->onConnection('long_running');

        return redirect()->to('/')->with('success', 'Account deletion underway. You will receive one last email when it\'s done.');
    }

    public function resetAccount(ResetAccountRequest $request, User $user, CharacterDeletion $characterDeletion)
    {
        if (auth()->user()->id !== $user->id) {
            return redirect()->back()->with('error', 'You cannot do that.');
        }

        $character = $user->character;

        $data = [
            'race_id' => $character->race->id,
            'class_id' => $character->class->id,
            'name' => $character->name,
            'guide' => false,
        ];

        if ($request->has('class')) {
            $data['class_id'] = ! is_null($request->class) ? $request->class : $character->class->id;
        }

        if ($request->has('race')) {
            $data['race_id'] = ! is_null($request->race) ? $request->race : $character->race->id;
        }

        $data['guide'] = true;

        $characterDeletion->deleteCharacterFromUser($character, $data);

        return response()->redirectToRoute('game')->with('success', 'Character has been re-rolled!');
    }
}
