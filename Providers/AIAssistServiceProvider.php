<?php
/** Attach the editor, administrator tools and optional inbox extensions. */
namespace Modules\HexawebAIAssist\Providers;

use Modules\HexaCore\Core\Core;
use App\Module;
use GuzzleHttp\Client;
use Modules\HexawebAIAssist\Drivers\FailureObserver;
use Illuminate\Routing\Events\RouteMatched;
use Illuminate\Support\ServiceProvider;
use Modules\HexawebAIAssist\Console\AnalyzeTickets;
use Modules\HexawebAIAssist\Console\Install;
use Modules\HexawebAIAssist\Console\MoveKeys;
use Modules\HexawebAIAssist\Drivers\Dispatcher;
use Modules\HexawebAIAssist\Drivers\PhoneKeys;
use Modules\HexawebAIAssist\Http\Routes;
use Modules\HexawebAIAssist\Logs\Conversation;
use Modules\HexawebAIAssist\Panel\Editor;
use Modules\HexawebAIAssist\Panel\Menu;
use Modules\HexawebAIAssist\Panel\Scripts;
use Modules\HexawebAIAssist\Settings\Features;

/** Attach the editor, administrator tools and optional inbox extensions. */
final class AIAssistServiceProvider extends ServiceProvider
{
    /** Keep the dispatcher local to the application and clear receipts after each call. */
    public function register(): void
    {
        $this->app->singleton(Dispatcher::class);
        $observer = new FailureObserver();
        $this->app->instance(FailureObserver::class, $observer);
        $this->app->resolving(Client::class, $observer->remember(...));
        // A host may already supply its own shared client before providers register.
        if ($this->app->resolved(Client::class) && $this->app->isShared(Client::class)) {
            $observer->remember($this->app->make(Client::class));
        }
    }

    /** Register the Core contract without importing keys or altering installation flags. */
    public function boot(): void
    {
        if (!Module::isActive('hexacore') || !class_exists(Core::class)) {
            return;
        }
        (new Features())->register();
        $this->loadViewsFrom(__DIR__.'/../Resources/views', 'hexawebaiassist');
        if (!$this->app->routesAreCached()) {
            (new Routes())->register($this->app['router']);
        }
        $this->commands([Install::class, MoveKeys::class, AnalyzeTickets::class]);
        $this->app['events']->listen(RouteMatched::class, [new PhoneKeys(),'matched']);
        $editor = new Editor();
        foreach (['reply_form.after','new_conversation_form.after'] as $hook) {
            \Eventy::addAction($hook, [$editor,'render'], 20, 1);
        }
        \Eventy::addAction('conversation.after_threads', [new Conversation(),'render'], 20, 1);
        \Eventy::addAction('menu.manage.append', [new Menu(),'render'], 22);
        \Eventy::addAction('javascript', [new Scripts(),'render'], 20);
        (new InboxHooks())->register();
    }
}
