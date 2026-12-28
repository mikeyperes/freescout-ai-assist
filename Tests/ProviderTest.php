<?php
/** Test a single-class provider through real hooks and a simulated transport. */
namespace Modules\HexawebAIAssist\Tests;

use App\Conversation;
use GuzzleHttp\Psr7\Response;
use Modules\HexaCore\Core\Core;
use Modules\HexawebAIAssist\Drivers\Catalog;
use Modules\HexawebAIAssist\Settings\Features;
use Modules\HexawebAIAssist\Tests\Providers\Example;

/** Prove that no provider-specific changes to shared screens or routing are needed. */
final class ProviderTest
{
    /** Capture real hooks against the synthetic mailbox. */
    private function render(string $hook): string
    {
        ob_start();
        \Eventy::action($hook, Conversation::findOrFail(1));
        return ob_get_clean();
    }

    /** Enable the fixture alongside both legacy drivers without touching either old key. */
    public function run(Desk $desk): void
    {
        $id = Example::ID;
        $desk->check('third','discovered and disabled',isset(Catalog::all()[$id]) && !Features::on($id),true);
        $desk->switches([$id=>true]);
        $desk->check('third','no key hides choice',!isset(Catalog::available()[$id]),true);
        // Match the administrator POST required by the real Core key store.
        $desk->request('/app-settings/hexacore','POST');
        Core::storeKey(Features::ID, $id, bin2hex(random_bytes(24)));
        $panel = $this->render('reply_form.after');
        $desk->check('third','three buttons, model and instructions',substr_count($panel,'class="hbt-provider-btn"')===3
            && str_contains($panel,'data-provider="example"') && str_contains($panel,'data-model-for="example"')
            && str_contains($panel,Example::DESCRIPTION) && str_contains($panel,Example::DEFAULT_MODEL),true);
        $base = '/hexaweb/ai/';
        $settings = $desk->visit($base.'settings')->getContent();
        $desk->check('third','settings, credit and existing provider links',str_contains($settings,'name="example_limit"')
            && str_contains($settings,'Example Engine $17.25 avail') && str_contains($settings,'/claude-assist/settings')
            && str_contains($settings,'/gpt-assist/settings'),true);
        $desk->check('third','templates list the new provider',str_contains($desk->visit($base.'templates')->getContent(),Example::LABEL),true);
        $desk->rejects('third','unsupported balance refresh',403,fn ()=>$desk->visit($base.'balance','POST',['provider'=>$id]));
        $desk->rejects('third','unknown model',422,fn ()=>$desk->post('compose',['provider'=>$id,'model'=>'other','prompt'=>'Answer']));
        $desk->as(2);
        $desk->rejects('third','settings restricted',403,fn ()=>$desk->visit($base.'settings'),true);
        $desk->as(1);
        $desk->mock->append(new Response(200, [], '{"answer":"Example result","read":10,"written":20}'));
        $answer = $desk->post('compose',['provider'=>$id,'prompt'=>'Answer','conversation_id'=>1]);
        $wire = $desk->mock->getLastRequest();
        $desk->check('third','compose, endpoint, usage and price', $answer['text']==='Example result'
            && $answer['_cost']===0.00012 && $answer['_tokens']===['in'=>10,'out'=>20]
            && (string) $wire->getUri()===Example::ENDPOINT && $wire->hasHeader('X-Example')
            && json_decode((string) $wire->getBody(),true)['engine']===Example::DEFAULT_MODEL);
        $logs = $desk->visit($base.'logs?provider=example')->getContent();
        $desk->check('third','log filter and entry',str_contains($logs,'value="example"')
            && str_contains($logs,'>Example Engine</span>') && str_contains($logs,Example::DEFAULT_MODEL),true);
        $history = $this->render('conversation.after_threads');
        $desk->check('third','conversation badge and balance',str_contains($history,'>Example Engine</span>')
            && str_contains($history,'Example Engine $17.25 avail'),true);
        $desk->switches([$id=>false]);
        $desk->rejects('third','disabled compose',403,fn ()=>$desk->post('compose',['provider'=>$id,'prompt'=>'Answer']));
    }
}
