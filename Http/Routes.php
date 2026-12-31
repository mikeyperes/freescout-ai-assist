<?php
/** Preserve the existing URLs and constrain all changes to authenticated POST requests. */
namespace Modules\HexawebAIAssist\Http;

use Illuminate\Routing\Router;
use Modules\MasterInbox\Http\Middleware\InboxGuard;
use Modules\HexawebAIAssist\Http\Controllers\AnalysisController;
use Modules\HexawebAIAssist\Http\Controllers\GrammarController;
use Modules\HexawebAIAssist\Http\Controllers\ReplyController;
use Modules\HexawebAIAssist\Http\Controllers\SettingsController;
use Modules\HexawebAIAssist\Http\Controllers\TemplatesController;
use Modules\HexawebAIAssist\Http\Controllers\LogsController;

/** Preserve the existing URLs and constrain all changes to authenticated POST requests. */
final class Routes
{
    /** Keep route names and paths stable for the reply editor and open pages. */
    public function register(Router $router): void
    {
        $router->group(['middleware'=>['web','auth'], 'prefix'=>'hexaweb/ai'], static function ($router) {
            $router->post('preview-prompt', ReplyController::class.'@previewPrompt')->name('hexaweb.ai.preview');
            foreach (['compose','template'] as $action) {
                $router->post($action, ReplyController::class.'@'.$action)->name('hexaweb.ai.'.$action);
            }
            $router->get('grammar', GrammarController::class.'@status')->name('hexaweb.ai.grammar');
            $router->post('grammar', GrammarController::class.'@fix')->middleware('throttle:20,1')->name('hexaweb.ai.grammar.fix');
            $router->get('templates', TemplatesController::class.'@templates')->name('hexaweb.ai.templates');
            $router->get('templates/{id}', TemplatesController::class.'@detail')
                ->where('id','[1-9][0-9]{0,9}')->name('hexaweb.ai.templates.detail');
            $router->post('templates/save', TemplatesController::class.'@templateSave')->name('hexaweb.ai.templates.save');
            $router->post('templates/delete', TemplatesController::class.'@templateDelete')->name('hexaweb.ai.templates.delete');
            $router->get('logs', LogsController::class.'@logs')->name('hexaweb.ai.logs');
            $router->post('logs/clear', LogsController::class.'@logsClear')->name('hexaweb.ai.logs.clear');
            $router->get('settings', SettingsController::class.'@settings')->name('hexaweb.ai.settings');
            $router->post('settings', SettingsController::class.'@settingsSave')->name('hexaweb.ai.settings.save');
            $router->post('test', SettingsController::class.'@test')->name('hexaweb.ai.test');
            $router->post('balance', SettingsController::class.'@refresh')->name('hexaweb.ai.balance');
            if (\App\Module::isActive('masterinbox') && class_exists(InboxGuard::class)) {
                $router->post('analyze/{id}', AnalysisController::class.'@analyze')
                    ->middleware(InboxGuard::class)->where('id','[1-9][0-9]{0,9}')->name('hexaweb.ai.analyze');
            }
        });
    }
}
