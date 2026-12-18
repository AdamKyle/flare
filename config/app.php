<?php

use App\Flare\Providers\EventsProvider;
use App\Flare\Providers\ServiceProvider;
use App\Flare\Support\GameVersion;
use App\Game\GuideQuests\Services\GuideQuestVisibilityService;
use App\Providers\AppServiceProvider;
use App\Providers\EventServiceProvider;
use App\Providers\HorizonServiceProvider;
use App\Providers\RouteServiceProvider;
use Illuminate\Auth\AuthServiceProvider;
use Illuminate\Auth\Passwords\PasswordResetServiceProvider;
use Illuminate\Broadcasting\BroadcastServiceProvider;
use Illuminate\Bus\BusServiceProvider;
use Illuminate\Cache\CacheServiceProvider;
use Illuminate\Cookie\CookieServiceProvider;
use Illuminate\Database\DatabaseServiceProvider;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Encryption\EncryptionServiceProvider;
use Illuminate\Filesystem\FilesystemServiceProvider;
use Illuminate\Foundation\Providers\ConsoleSupportServiceProvider;
use Illuminate\Foundation\Providers\FoundationServiceProvider;
use Illuminate\Hashing\HashServiceProvider;
use Illuminate\Mail\MailServiceProvider;
use Illuminate\Notifications\NotificationServiceProvider;
use Illuminate\Pagination\PaginationServiceProvider;
use Illuminate\Pipeline\PipelineServiceProvider;
use Illuminate\Queue\QueueServiceProvider;
use Illuminate\Redis\RedisServiceProvider;
use Illuminate\Session\SessionServiceProvider;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Request;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Str;
use Illuminate\Translation\TranslationServiceProvider;
use Illuminate\Validation\ValidationServiceProvider;
use Illuminate\View\ViewServiceProvider;

return [

    /*
    |--------------------------------------------------------------------------
    | Application Name
    |--------------------------------------------------------------------------
    |
    | This value is the name of your application. This value is used when the
    | framework needs to place the application's name in a notification or
    | any other location as required by the application or its packages.
    |
    */

    'name' => env('APP_NAME', 'Laravel'),

    /*
    |--------------------------------------------------------------------------
    | Application Environment
    |--------------------------------------------------------------------------
    |
    | This value determines the "environment" your application is currently
    | running in. This may determine how you prefer to configure various
    | services the application utilizes. Set this in your ".env" file.
    |
    */

    'env' => env('APP_ENV', 'production'),

    /*
    |--------------------------------------------------------------------------
    | Accounts Kept By The Development Anonymiser
    |--------------------------------------------------------------------------
    |
    | Comma separated emails whose users, characters and kingdoms the
    | anonymise:development-database command leaves untouched.
    |
    */

    'anonymise_keep_emails' => array_values(array_filter(array_map('trim', explode(',', env('ANONYMISE_KEEP_EMAILS', ''))))),

    /*
    |--------------------------------------------------------------------------
    | Application Debug Mode
    |--------------------------------------------------------------------------
    |
    | When your application is in debug mode, detailed error messages with
    | stack traces will be shown on every error that occurs within your
    | application. If disabled, a simple generic error page is shown.
    |
    */

    'debug' => env('APP_DEBUG', false),

    /*
    |--------------------------------------------------------------------------
    | Application URL
    |--------------------------------------------------------------------------
    |
    | This URL is used by the console to properly generate URLs when using
    | the Artisan command line tool. You should set this to the root of
    | your application so that it is used when running Artisan tasks.
    |
    */

    'url' => env('APP_URL', 'http://localhost'),

    'asset_url' => env('ASSET_URL', null),

    /*
    |--------------------------------------------------------------------------
    | Application Timezone
    |--------------------------------------------------------------------------
    |
    | Here you may specify the default timezone for your application, which
    | will be used by the PHP date and date-time functions. We have gone
    | ahead and set this to a sensible default for you out of the box.
    |
    */

    'timezone' => env('TIME_ZONE', 'UTC'),

    /*
    |--------------------------------------------------------------------------
    | Application Login/Registration
    |--------------------------------------------------------------------------
    |
    | Allow us to programmatically disable login and registration
    |
    */

    'disabled_reg_and_login' => env('DISABLE_REG_AND_LOGIN', false),

    'allowed_email' => env('ALLOWED_CHARACTER_EMAIL', null),

    /*
    |--------------------------------------------------------------------------
    | Application Locale Configuration
    |--------------------------------------------------------------------------
    |
    | The application locale determines the default locale that will be used
    | by the translation service provider. You are free to set this value
    | to any of the locales which will be supported by the application.
    |
    */

    'locale' => 'en',

    /*
    |--------------------------------------------------------------------------
    | Application Fallback Locale
    |--------------------------------------------------------------------------
    |
    | The fallback locale determines the locale to use when the current one
    | is not available. You may change the value to correspond to any of
    | the language folders that are provided through your application.
    |
    */

    'fallback_locale' => 'en',

    /*
    |--------------------------------------------------------------------------
    | Faker Locale
    |--------------------------------------------------------------------------
    |
    | This locale will be used by the Faker PHP library when generating fake
    | data for your database seeds. For example, this will be used to get
    | localized telephone numbers, street address information and more.
    |
    */

    'faker_locale' => 'en_US',

    /*
    |--------------------------------------------------------------------------
    | Encryption Key
    |--------------------------------------------------------------------------
    |
    | This key is used by the Illuminate encrypter service and should be set
    | to a random, 32 character string, otherwise these encrypted strings
    | will not be safe. Please do this before deploying an application!
    |
    */

    'key' => env('APP_KEY'),

    'cipher' => 'AES-256-CBC',

    /*
    |--------------------------------------------------------------------------
    | Autoloaded Service Providers
    |--------------------------------------------------------------------------
    |
    | The service providers listed here will be automatically loaded on the
    | request to your application. Feel free to add your own services to
    | this array to grant expanded functionality to your applications.
    |
    */

    'providers' => [

        /*
         * Laravel Framework Service Providers...
         */
        AuthServiceProvider::class,
        BroadcastServiceProvider::class,
        BusServiceProvider::class,
        CacheServiceProvider::class,
        ConsoleSupportServiceProvider::class,
        CookieServiceProvider::class,
        DatabaseServiceProvider::class,
        EncryptionServiceProvider::class,
        FilesystemServiceProvider::class,
        FoundationServiceProvider::class,
        HashServiceProvider::class,
        MailServiceProvider::class,
        NotificationServiceProvider::class,
        PaginationServiceProvider::class,
        PipelineServiceProvider::class,
        QueueServiceProvider::class,
        RedisServiceProvider::class,
        PasswordResetServiceProvider::class,
        SessionServiceProvider::class,
        TranslationServiceProvider::class,
        ValidationServiceProvider::class,
        ViewServiceProvider::class,

        /*
         * Application Service Providers...
         */
        AppServiceProvider::class,
        App\Providers\AuthServiceProvider::class,
        App\Providers\BroadcastServiceProvider::class,
        EventServiceProvider::class,
        HorizonServiceProvider::class,

        /**
         * Flare Related
         */
        ServiceProvider::class,
        EventsProvider::class,
        App\Flare\GemWorldGeneration\Providers\ServiceProvider::class,
        App\Flare\MapGenerator\Providers\ServiceProvider::class,
        App\Flare\GameImporter\Providers\ServiceProvider::class,
        App\Game\Core\Items\Providers\ServiceProvider::class,
        App\Game\Core\Chance\Providers\ServiceProvider::class,

        /**
         * Component Related
         */
        App\Flare\Github\Providers\ServiceProvider::class,
        App\Flare\ImageGeneration\Providers\ServiceProvider::class,

        /**
         * Admin Related
         */
        App\Admin\Providers\ServiceProvider::class,

        /**
         * Game Event Providers
         */
        App\Game\Core\Providers\EventsProvider::class,
        App\Game\Battle\Providers\EventsProvider::class,
        App\Game\Character\CharacterAttack\Providers\EventsProvider::class,
        App\Game\Character\CharacterCreation\Providers\EventsProvider::class,
        App\Game\Skills\Providers\EventsProvider::class,

        /**
         * Gem Actions
         */
        App\Game\Gems\Providers\ServiceProvider::class,

        /**
         * Npc Actions
         */
        App\Game\Npcs\Providers\ServiceProvider::class,

        /**
         * Game Related
         */
        App\Game\Events\Providers\ServiceProvider::class,

        // Automation Providers
        App\Game\Automation\Exploration\Providers\ServiceProvider::class,
        App\Game\Automation\Delve\Providers\ServiceProvider::class,
        App\Game\Automation\FactionLoyalty\Providers\ServiceProvider::class,
        App\Game\Automation\BatchCrafting\Providers\ServiceProvider::class,

        App\Game\Character\Providers\ServiceProvider::class,
        App\Game\Character\Builders\AttackBuilders\Providers\ServiceProvider::class,
        App\Game\Character\Builders\InformationBuilders\Providers\ServiceProvider::class,
        App\Game\Character\Builders\StatDetailsBuilder\Providers\ServiceProvider::class,
        App\Game\Character\CharacterCreation\Providers\ServiceProvider::class,
        App\Game\Character\CharacterInventory\Providers\ServiceProvider::class,
        App\Game\Battle\Providers\ServiceProvider::class,
        App\Game\BattleRewardProcessing\Providers\ServiceProvider::class,
        App\Game\Messages\Providers\EventsProvider::class,
        App\Game\Messages\Providers\ServiceProvider::class,
        App\Game\Maps\Providers\EventsProvider::class,
        App\Game\Maps\Providers\ServiceProvider::class,
        App\Game\Kingdoms\Providers\ServiceProvider::class,
        App\Game\Skills\Providers\ServiceProvider::class,
        App\Game\Market\Providers\ServiceProvider::class,
        App\Game\Shop\Providers\EventsProvider::class,
        App\Game\Quests\Providers\ServiceProvider::class,
        App\Game\GuideQuests\Providers\EventsProvider::class,
        App\Game\GuideQuests\Providers\ServiceProvider::class,
        App\Game\SpecialtyShops\Providers\ServiceProvider::class,
        App\Game\Gambler\Providers\ServiceProvider::class,
        App\Game\Reincarnate\Providers\ServiceProvider::class,
        App\Game\ClassRanks\Providers\ServiceProvider::class,
        App\Game\Raids\Providers\ServiceProvider::class,
        App\Game\Factions\FactionLoyalty\Providers\ServiceProvider::class,
        App\Game\Tops\Providers\ServiceProvider::class,
        App\Game\Info\WhosPlaying\Providers\ServiceProvider::class,

        // App Main Router Provider
        //
        // Moved here in order to allow for middleware in flare and or game to be used at a top level if needed
        RouteServiceProvider::class,
    ],

    /*
    |--------------------------------------------------------------------------
    | Class Aliases
    |--------------------------------------------------------------------------
    |
    | This array of class aliases will be registered when this application
    | is started. However, feel free to register as many as you wish as
    | the aliases are "lazy" loaded so they don't hinder performance.
    |
    */

    'aliases' => [

        'App' => Illuminate\Support\Facades\App::class,
        'Arr' => Arr::class,
        'Artisan' => Artisan::class,
        'Auth' => Auth::class,
        'Blade' => Blade::class,
        'Broadcast' => Broadcast::class,
        'Bus' => Bus::class,
        'Cache' => Cache::class,
        'Config' => Config::class,
        'Cookie' => Cookie::class,
        'Crypt' => Crypt::class,
        'DB' => DB::class,
        'Eloquent' => Model::class,
        'Event' => Event::class,
        'File' => File::class,
        'Gate' => Gate::class,
        'Hash' => Hash::class,
        'Lang' => Lang::class,
        'Log' => Log::class,
        'Mail' => Mail::class,
        'Notification' => Notification::class,
        'Password' => Password::class,
        'Queue' => Queue::class,
        'Redirect' => Redirect::class,
        'Redis' => Redis::class,
        'Request' => Request::class,
        'Response' => Response::class,
        'Route' => Route::class,
        'Schema' => Schema::class,
        'Session' => Session::class,
        'Storage' => Storage::class,
        'Str' => Str::class,
        'URL' => URL::class,
        'Validator' => Validator::class,
        'View' => View::class,

        /**
         * Game Related
         */
        'GameVersion' => GameVersion::class,
        'GuideQuests' => GuideQuestVisibilityService::class,
    ],

];
