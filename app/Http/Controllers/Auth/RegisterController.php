<?php

namespace App\Http\Controllers\Auth;

use App\Flare\Jobs\RegisterMessage;
use App\Flare\Models\GameClass;
use App\Flare\Models\GameMap;
use App\Flare\Models\GameRace;
use App\Flare\Services\CanUserEnterSiteService;
use App\Flare\Services\RegisterUserService;
use App\Game\Character\CharacterCreation\Events\CreateCharacterEvent;
use App\Game\Core\Rules\BaseGameClass;
use App\Http\Controllers\Controller;
use Illuminate\Auth\Events\Registered;
use Illuminate\Contracts\Validation\Validator as RequestValidator;
use Illuminate\Foundation\Auth\RegistersUsers;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RegisterController extends Controller
{
    use RegistersUsers;

    private string $redirectTo = '/';

    /**
     * @param CanUserEnterSiteService $canUserEnterSiteService
     * @param RegisterUserService $registerUserService
     */
    public function __construct(
        private readonly CanUserEnterSiteService $canUserEnterSiteService,
        private readonly RegisterUserService $registerUserService,
    ) {
        $this->middleware('guest');
    }

    /**
     * Get a validator for an incoming registration request.
     *
     * @param array $data
     * @return RequestValidator
     */
    private function validator(array $data): RequestValidator
    {
        return Validator::make($data, [
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'password' => ['required', 'string', 'min:10', 'confirmed'],
            'name' => ['required', 'string', 'min:5', 'max:15', 'unique:characters', 'regex:/^[a-zA-Z0-9]+$/'],
            'race' => ['required', 'integer', Rule::exists('game_races', 'id')],
            'class' => ['required', 'integer', new BaseGameClass],
        ]);
    }

    /**
     * Register a new user, create their character on the default map, log them in and redirect them home.
     *
     * @param Request $request
     * @return RedirectResponse
     *
     * @throws ValidationException
     */
    public function register(Request $request): RedirectResponse
    {
        $map = GameMap::where('default', true)->first();

        if (is_null($map)) {
            return redirect()->back()->with('error', 'No game map has been set as default or created. Registration is disabled.');
        }

        $this->validator($request->all())->validate();

        if (! $this->canUserEnterSiteService->canUserEnterSite($request->email)) {
            return redirect()->back()->with('error', 'I am sorry, right now the Registration and Login has been disabled while server maintenance and stability testing is taking place. We will be back up and running soon!');
        }

        $result = $this->registerUserService->registerUser($request->email, $request->password, $request->ip());

        if ($result['status'] !== 200) {
            return redirect()->back()->with('error', $result['message']);
        }

        $user = $result['user'];

        event(new Registered($user));

        event(new CreateCharacterEvent($user, $map, $request));

        $this->guard()->login($user);

        RegisterMessage::dispatch($user->character)->delay(now()->addSeconds(5));

        return redirect($this->redirectPath());
    }

    /**
     * Show the registration form with every race and only the classes that need no other class first.
     *
     * @return View
     */
    public function showRegistrationForm(): View
    {
        return view('auth.register', [
            'races' => GameRace::pluck('name', 'id'),
            'classes' => GameClass::whereNull('primary_required_class_id')
                ->whereNull('secondary_required_class_id')
                ->pluck('name', 'id'),
        ]);
    }
}
