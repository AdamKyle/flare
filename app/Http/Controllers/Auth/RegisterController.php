<?php

namespace App\Http\Controllers\Auth;

use App\Flare\Jobs\RegisterMessage;
use App\Flare\Models\GameClass;
use App\Flare\Models\GameMap;
use App\Flare\Models\GameRace;
use App\Flare\Models\User;
use App\Flare\Services\CanUserEnterSiteService;
use App\Game\Character\CharacterCreation\Events\CreateCharacterEvent;
use App\Game\Core\Rules\BaseGameClass;
use App\Http\Controllers\Controller;
use Exception;
use Illuminate\Auth\Events\Registered;
use Illuminate\Contracts\Validation\Validator as RequestValidator;
use Illuminate\Foundation\Auth\RegistersUsers;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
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
     */
    public function __construct(private readonly CanUserEnterSiteService $canUserEnterSiteService)
    {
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
     * Create a new user instance after a valid registration.
     *
     * @param array $data
     * @param string $ip
     * @return User
     *
     * @throws Exception
     */
    private function create(array $data, string $ip): User
    {
        $user = User::where('ip_address', $ip)->where('is_banned', true)->first();

        if ($user) {
            $until = ! is_null($user->unbanned_at) ? $user->unbanned_at->format('l jS \\of F Y h:i:s A').' '.$user->unbanned_at->timezoneName.'.' : 'Forever.';

            throw new Exception('You have been banned until: '.$until);
        }

        if (User::where('ip_address', $ip)->count() >= 10 && env('APP_ENV') !== 'local') {
            throw new Exception('You cannot register anymore characters.');
        }

        return User::create([
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'ip_address' => $ip,
            'last_logged_in' => now(),
            'guide_enabled' => true,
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

        try {
            $user = $this->create($request->all(), $request->ip());
        } catch (Exception $exception) {
            return redirect()->back()->with('error', $exception->getMessage());
        }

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
