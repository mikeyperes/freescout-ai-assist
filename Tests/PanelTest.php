<?php
/** Exercise both FreeScout placement hooks and the installed themes. */
namespace Modules\HexawebAIAssist\Tests;

use App\Conversation;
use Modules\HexawebAIAssist\Panel\Scripts;

/** Exercise both FreeScout placement hooks and the installed themes. */
final class PanelTest
{
    /** Capture an actual listener without opening a real conversation. */
    private function render(string $hook, int $id): string
    {
        ob_start();
        \Eventy::action($hook, Conversation::findOrFail($id));
        return ob_get_clean();
    }

    /** Check panel placement, settings, denied reads and offline browser behavior. */
    public function run(Desk $desk): void
    {
        $panel = $this->render('reply_form.after',1);
        $desk->check('panel','reply hook and four tabs', substr_count($panel,'class="hbt-action-tab"') === 4, true);
        $desk->check('panel','new conversation hook', str_contains($this->render('new_conversation_form.after',1),'hbt-ai-wrap'),true);
        $desk->check('panel','sidebar and reset',str_contains($panel,'#conv-layout #hbt-ai-wrap { padding-right:280px; }')
            && str_contains($panel,'@media(max-width:1100px)') && str_contains($panel,'padding-right:0;'));
        $desk->check('panel','provider and model choices',substr_count($panel,'class="hbt-provider-btn"') === 2
            && substr_count($panel,'data-model-for="') === 2);
        $desk->switches(['compose'=>false,'templates'=>false,'polish'=>false]);
        $off = $this->render('reply_form.after',1);
        $desk->check('panel','each tab off', !str_contains($off,'id="hbt-panel-compose"')
            && !str_contains($off,'id="hbt-panel-templates"') && !str_contains($off,'id="hbt-panel-polish"'));
        $desk->switches(['panel'=>false,'compose'=>true,'templates'=>true,'polish'=>true]);
        $desk->check('panel','master panel off',$this->render('reply_form.after',1) === '');
        $desk->switches(['panel'=>true]);
        session()->put('hexacore_view_as',2);
        $desk->check('panel','View As hides editor',$this->render('reply_form.after',1) === '',true);
        session()->forget('hexacore_view_as');
        $desk->as(2);
        $desk->check('panel','outside mailbox',$this->render('reply_form.after',4) === '',true);
        $desk->as(1);
        ob_start();
        (new Scripts())->render();
        $script = ob_get_clean();
        $desk->check('panel','no panel relocation or literal colors',
            !str_contains($script, '$wrap.appendTo') && !preg_match('/(?<!&)#[a-f0-9]{3,8}\b|rgba?\(/i', $panel.$script));
        $desk->check('panel','no raw source colors in views or scripts', $this->namedColors());
        if (getenv('AI_BROWSER') === '1') {
            (new ThemeTest())->run($desk, $panel, $script);
        }
    }

    /** Distinguish numeric HTML entities from literal CSS colors. */
    private function namedColors(): bool
    {
        $root = dirname(__DIR__);
        foreach (['Resources/views/theme.blade.php','Resources/views/*/*.php','Public/js/*.js'] as $pattern) {
            foreach (glob($root.'/'.$pattern) as $file) {
                if (preg_match('/(?<!&)#[0-9a-f]{3,8}\b|(?:rgba?|hsla?)\(|(?:color|background)\s*:\s*(?:white|black|red|green|blue|gray|grey)\b/i', file_get_contents($file))) {
                    return false;
                }
            }
        }
        return true;
    }
}
