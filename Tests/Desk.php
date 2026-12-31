<?php
/** Isolated framework fixture with no application bootstrap or production data. */
namespace Modules\HexawebAIAssist\Tests;

use App\Option;
use Modules\HexawebAIAssist\Drivers\Catalog;
use Modules\HexawebAIAssist\Settings\Features;
use Modules\HexawebAIAssist\Providers\AIAssistServiceProvider;
use Modules\HexawebAIAssist\Database\Migrations\EditorTables;
use Modules\HexawebAIAssist\Database\Migrations\InsightTables;
use Modules\HexaCore\Core\Core;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;

use App\Conversation;
use App\Mailbox;
use App\User;
use Illuminate\Foundation\Application;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Facade;
use Modules\HexaCore\Providers\HexaCoreServiceProvider;

/** Boot real FreeScout classes against an in-memory SQLite database. */
final class Desk
{
    public MockHandler $mock;
    public string $compiled;
    private array $counts = [];
    private array $modes = [];
    private Application $app;

    /** Run each suite once, removing only the generated fixture views. */
    public function run(): void
    {
        $this->compiled = __DIR__.'/.views-'.bin2hex(random_bytes(8));
        mkdir($this->compiled, 0700);
        try {
            $this->boot();
            $this->seed();
            $this->install();
            foreach ([PanelTest::class, EditorTest::class, GrammarTest::class, FailureTest::class, AdminTest::class, ProviderTest::class, InsightTest::class, TransferTest::class] as $suite) {
                (new $suite())->run($this);
            }
            echo json_encode($this->counts, JSON_THROW_ON_ERROR).PHP_EOL;
            echo json_encode($this->modes, JSON_THROW_ON_ERROR).PHP_EOL;
            echo 'TOTAL '.array_sum($this->counts).' passed'.PHP_EOL;
        } finally {
            foreach (glob($this->compiled.'/*') as $file) {
                unlink($file);
            }
            rmdir($this->compiled);
        }
    }

    /** Register just the framework providers needed by this module. */
    private function boot(): void
    {
        $root = dirname(__DIR__, 3);
        $app = $this->app = new Application($root);
        $app->instance('env', 'isolated');
        $app->instance('config', new \Illuminate\Config\Repository([
            'app' => ['locale' => 'en', 'fallback_locale' => 'en', 'timezone' => 'UTC'],
            'database' => ['default' => 'test', 'connections' => [
                'test' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => ''],
            ]],
            'session' => ['driver' => 'array', 'cookie' => 'fixture', 'lifetime' => 10, 'path' => '/', 'domain' => null, 'secure' => true],
            'cache' => ['default' => 'array', 'stores' => ['array' => ['driver' => 'array']]],
            'auth' => ['defaults' => ['guard' => 'web'], 'guards' => ['web' => ['driver' => 'session', 'provider' => 'users']],
                'providers' => ['users' => ['driver' => 'eloquent', 'model' => User::class]]],
            'activitylog' => require $root.'/config/activitylog.php',
            'view' => ['paths' => [__DIR__.'/views', $root.'/resources/views'], 'compiled' => $this->compiled],
        ]));
        Facade::setFacadeApplication($app);
        foreach (['Schema'=>\Illuminate\Support\Facades\Schema::class,'Eventy' => \TorMorten\Eventy\Facades\Events::class, 'DB' => DB::class,
            'URL' => \Illuminate\Support\Facades\URL::class, 'Helper' => \App\Misc\Helper::class, 'Option' => \App\Option::class,
            'Config' => \Illuminate\Support\Facades\Config::class, 'Auth' => \Illuminate\Support\Facades\Auth::class,
            'Cache' => \Illuminate\Support\Facades\Cache::class, 'Session' => \Illuminate\Support\Facades\Session::class,
            'MailHelper' => \App\Misc\Mail::class,
            'Route' => \Illuminate\Support\Facades\Route::class] as $alias => $class) {
            class_alias($class, $alias);
        }
        $app->instance('encrypter', new \Illuminate\Encryption\Encrypter(random_bytes(32), 'AES-256-CBC'));
        foreach ([\Illuminate\Filesystem\FilesystemServiceProvider::class, \Illuminate\Translation\TranslationServiceProvider::class,
            \Illuminate\Database\DatabaseServiceProvider::class, \Illuminate\Cache\CacheServiceProvider::class,
            \Illuminate\Session\SessionServiceProvider::class, \Illuminate\Cookie\CookieServiceProvider::class,
            \Illuminate\Auth\AuthServiceProvider::class, \Illuminate\Hashing\HashServiceProvider::class,
            \Illuminate\View\ViewServiceProvider::class, \TorMorten\Eventy\EventServiceProvider::class,
            \Illuminate\Pagination\PaginationServiceProvider::class, \Spatie\Activitylog\ActivitylogServiceProvider::class, HexaCoreServiceProvider::class] as $provider) {
            $app->register($provider);
        }
        $app->boot();
        $app['session.store']->start();
        $this->request('/');
        $this->check('isolation', 'memory database, no mail, queue or notifications',
            DB::connection()->getDatabaseName() === ':memory:' && DB::getDriverName() === 'sqlite'
            && !$app->bound('mailer') && !$app->bound('queue') && !$app->bound('notifications'));
        $app->make(\Illuminate\Contracts\Auth\Access\Gate::class)->policy(Conversation::class, \App\Policies\ConversationPolicy::class);
        $router = $app['router'];
        $router->middlewareGroup('web', [\App\Http\Middleware\VerifyCsrfToken::class, \App\Http\Middleware\TrimStrings::class,
            \Illuminate\Foundation\Http\Middleware\ConvertEmptyStringsToNull::class]);
        $router->aliasMiddleware('throttle', \Illuminate\Routing\Middleware\ThrottleRequests::class);
        $router->aliasMiddleware('auth', \Illuminate\Auth\Middleware\Authenticate::class);
        $router->get('app-settings/{section}', \App\Http\Controllers\SettingsController::class.'@view')->name('settings');

        $router->getRoutes()->refreshNameLookups();
    }

    /** Generate synthetic staff, mailbox membership and published ticket records. */
    private function seed(): void
    {
        DB::unprepared('
            CREATE TABLE users (id INTEGER PRIMARY KEY, role INTEGER, type INTEGER, status INTEGER, permissions TEXT,
                first_name TEXT, last_name TEXT, timezone TEXT);
            CREATE TABLE modules (id INTEGER PRIMARY KEY, alias TEXT, active INTEGER);
            CREATE TABLE options (id INTEGER PRIMARY KEY, name TEXT UNIQUE, value TEXT);
            CREATE TABLE activity_logs (id INTEGER PRIMARY KEY, log_name TEXT, description TEXT, subject_id INTEGER,
                subject_type TEXT, causer_id INTEGER, causer_type TEXT, properties TEXT, created_at TEXT, updated_at TEXT);
            CREATE TABLE mailboxes (id INTEGER PRIMARY KEY, name TEXT, meta TEXT);
            CREATE TABLE mailbox_user (user_id INTEGER, mailbox_id INTEGER, hide INTEGER, mute INTEGER, access TEXT);
            CREATE TABLE conversations (id INTEGER PRIMARY KEY, mailbox_id INTEGER, user_id INTEGER, created_by_user_id INTEGER, state INTEGER,
                subject TEXT, updated_at TEXT, threads_count INTEGER DEFAULT 0,
                status INTEGER, last_reply_from INTEGER, last_reply_at TEXT, created_at TEXT, customer_id INTEGER);
            CREATE TABLE customers (id INTEGER PRIMARY KEY, first_name TEXT, last_name TEXT);
            CREATE TABLE master_inbox_user_states (user_id INTEGER, conversation_id INTEGER, needs_attention_hidden_until TEXT);
            CREATE TABLE threads (id INTEGER PRIMARY KEY, conversation_id INTEGER, type INTEGER, state INTEGER, body TEXT);
        ');
        DB::table('modules')->insert(['alias' => 'hexacore', 'active' => 1]);
        foreach (range(1, 5) as $id) {
            DB::table('users')->insert(['id' => $id, 'type' => User::TYPE_USER,
                'status' => $id === 4 ? User::STATUS_DISABLED : User::STATUS_ACTIVE,
                'role' => $id === 1 ? User::ROLE_ADMIN : User::ROLE_USER,
                'permissions' => json_encode($id === 2 ? [User::PERM_ONLY_ASSIGNED_TICKETS => true] : [])]);
        }
        foreach (range(1, 4) as $id) {
            DB::table('mailboxes')->insert(['id' => $id, 'name' => (string) $id,
                'meta' => json_encode($id === 3 ? ['st' => Mailbox::STATE_ARCHIVED] : [])]);
            foreach ([2, 3] as $staff) {
                if ($id !== 2) {
                    DB::table('mailbox_user')->insert(['user_id' => $staff, 'mailbox_id' => $id, 'hide' => (int) ($id === 4)]);
                }
            }
        }
        foreach ([[1, 2, 3], [1, 3, 3], [1, 3, 2], [2, 2, 2], [3, 2, 2], [4, 2, 2]] as [$box, $staff, $creator]) {
            DB::table('conversations')->insert(['mailbox_id' => $box, 'user_id' => $staff,
                'created_by_user_id' => $creator, 'state' => Conversation::STATE_PUBLISHED]);
        }
    }

    /** Start a request attached solely to the fixture's array session. */
    public function request(string $path, string $method = 'GET', array $input = []): Request
    {
        $request = Request::create($path, $method, $input);
        $request->setUserResolver(static fn () => auth()->user());
        $request->setLaravelSession(app('session.store'));
        $this->app->instance('request', $request);
        return $request;
    }

    /** Route a synthetic request through real controller and middleware bindings. */
    public function visit(string $path, string $method = 'GET', array $input = [])
    {
        if ($method === 'POST') {
            $input += ['_token' => app('session.store')->token()];
        }
        return app('router')->dispatch($this->request($path, $method, $input));
    }

    /** Select a fixture user without a login event. */
    public function as(int $id): void
    {
        auth()->setUser(User::findOrFail($id));
        $this->request('/');
    }

    /** Count each successful check and report its execution category. */
    public function check(string $group, string $case, bool $ok, bool $real = false): void
    {
        if (!$ok) {
            throw new \RuntimeException('FAIL '.$group.' '.$case);
        }
        $mode = $real ? 'real FreeScout' : 'simulated';
        $this->modes[$mode] = ($this->modes[$mode] ?? 0) + 1;
        $this->counts[$group] = ($this->counts[$group] ?? 0) + 1;
        echo 'PASS ['.$mode.'] '.$group.' '.$case.PHP_EOL;
    }

    /** Verify a precise rejection rather than accepting any unrelated failure. */
    public function rejects(string $group, string $case, int|string $expected, callable $run, bool $real = false): void
    {
        try {
            $run();
        } catch (\Throwable $error) {
            $actual = match (true) {
                $error instanceof \Symfony\Component\HttpKernel\Exception\HttpExceptionInterface => $error->getStatusCode(),
                $error instanceof \Illuminate\Database\Eloquent\ModelNotFoundException => 404,
                $error instanceof \Illuminate\Auth\AuthenticationException => 401,
                default => get_class($error),
            };
            if ($expected !== $actual) {
                throw $error;
            }
            $this->check($group, $case, true, $real);
            return;
        }
        $this->check($group, $case, false, $real);
    }

    /** Attach the actual module with synthetic options and an offline-only client. */
    private function install(): void
    {
        app('router')->any('api/v3/{path}', static fn ()=>'fixture')->where('path','.*')->name('hexa-api.call');
        $this->mock = new MockHandler();
        // Exercise normal container resolution while every outgoing request stays on the mock stack.
        app()->singleton(Client::class, fn ()=>new Client(['handler'=>HandlerStack::create($this->mock)]));
        foreach (['masterinbox','hexacoreapi','hexawebaiassist','hexawebclaudeassist','hexawebgptassist'] as $alias) {
            DB::table('modules')->insert(compact('alias') + ['active'=>1]);
        }
        \App\Module::clearModulesCache();
        foreach (['claude','gpt'] as $id) {
            Option::set($id.'_assist.enabled',1);
            Option::set($id.'_assist.api_key_encrypted', app('encrypter')->encryptString(bin2hex(random_bytes(24))));
        }
        (new EditorTables())->install();
        (new InsightTables())->install();
        $this->as(1);
        Catalog::all();
        Catalog::discover(__DIR__.'/Providers', __NAMESPACE__.'\\Providers');
        // Generate links without entering a conversation or registering its side effects.
        app('router')->get('conversation/{id}', static fn () => 'fixture')->name('conversations.view');
        app()->register(\Modules\MasterInbox\Providers\MasterInboxServiceProvider::class);
        app()->register(AIAssistServiceProvider::class);
        app('router')->getRoutes()->refreshNameLookups();
        $this->check('installation','two active legacy drivers and no saved Core switches',
            Features::legacy() && !Option::where('name',Features::OPTION)->exists() && Features::on('panel'), true);
    }

    /** Change only the isolated option record and invalidate the request cache. */
    public function switches(array $parts, array $fields = []): void
    {
        $values = Core::values(Features::ID);
        $values['parts'] = $parts + ($values['parts'] ?? []);
        $values['fields'] = $fields + ($values['fields'] ?? []);
        Option::set(Features::OPTION, $values);
        unset(Option::$cache[Features::OPTION]);
    }

    /** Supply a deterministic provider body without allowing network fallback. */
    public function answer(string $text, string $provider = 'claude'): void
    {
        $body = $provider === 'claude'
            ? ['content'=>[['text'=>$text]], 'usage'=>['input_tokens'=>20,'output_tokens'=>10]]
            : ['choices'=>[['message'=>['content'=>$text]]], 'usage'=>['prompt_tokens'=>20,'completion_tokens'=>10]];
        $this->mock->append(new Response(200, [], json_encode($body)));
    }

    /** Use the real CSRF-protected editor route and decode its public result. */
    public function post(string $path, array $data): array
    {
        $response = $this->visit('/hexaweb/ai/'.$path,'POST',$data);
        return json_decode($response->getContent(), true, 512, JSON_THROW_ON_ERROR);
    }
}
