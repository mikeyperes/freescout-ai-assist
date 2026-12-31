<?php
/** Hold the website's Grammar button to the phone app's own calls, on a memory engine with offline answers. */
namespace Modules\HexawebAIAssist\Tests;

use app_hexa_package_engine\Engine;
use app_hexa_package_engine\Host\HttpResult;
use app_hexa_package_engine\Registry\Registry;
use app_hexa_package_engine\Testing\Client;
use app_hexa_package_engine\Testing\MemoryHost;
use app_hexa_package_grammar_fix\Fixer;
use app_hexa_package_grammar_fix\GrammarFixExtension;
use app_hexa_package_grammar_fix\Styles;
use App\Module;
use Illuminate\Support\Facades\DB;
use Modules\HexaCoreApi\Tickets\Writing\HostAiKeys;
use Modules\HexawebAIAssist\Panel\Scripts;

/** Hold the website's Grammar button to the phone app's own calls, on a memory engine with offline answers. */
final class GrammarTest
{
    private MemoryHost $memory;

    /** Compare both ways in, then every refusal, the log line, the switches and the page. */
    public function run(Desk $desk): void
    {
        $desk->check('grammar','says why without the app module',$this->reasonWithout($desk));
        // The app module loads its packages itself on a help desk; this desk only borrows them.
        require_once dirname(__DIR__, 2).'/HexaCoreApi/vendor/autoload.php';
        $this->memory = new MemoryHost();
        $this->memory->addPerson('1','ada@example.com','a-long-password','user',true,'Ada Staff');
        app()->instance(Engine::class, $this->engine(static fn () => ''));
        $status = $this->status($desk);
        $desk->check('grammar','says why without a key',!$status['available'] && str_contains($status['msg'],'no AI key'));
        app()->instance(Engine::class, $this->engine(HostAiKeys::for(...)));
        $this->styles($desk);
        $this->refusals($desk);
        $this->records($desk);
        $this->switches($desk);
        if (getenv('AI_BROWSER') === '1') {
            (new GrammarPageTest())->run($desk, $this->script());
        }
    }

    /** The package's extension on a real engine, as the app module registers it. */
    private function engine(\Closure $key): Engine
    {
        $registry = new Registry();
        (new GrammarFixExtension($key))->register($registry);
        return new Engine($this->memory->host(), $registry);
    }

    /** Read the menu's address through the real route. */
    private function status(Desk $desk): array
    {
        return json_decode($desk->visit('/hexaweb/ai/grammar')->getContent(), true, 512, JSON_THROW_ON_ERROR);
    }

    /** A help desk without the app module still answers in words. */
    private function reasonWithout(Desk $desk): bool
    {
        Module::setActive('hexacoreapi', false);
        Module::clearModulesCache();
        $status = $this->status($desk);
        $answer = $desk->post('grammar', ['text'=>'helo','style'=>'fix']);
        Module::setActive('hexacoreapi', true);
        Module::clearModulesCache();
        return !$status['available'] && str_contains($status['msg'],'Mobile app & API') && $answer['status'] === 'error' && $answer['msg'] === $status['msg'];
    }

    /** The same text through a signed-in phone and through the button: same styles, same request, same answer. */
    private function styles(Desk $desk): void
    {
        $phone = $this->phone();
        $status = $this->status($desk);
        $app = $phone('GET','/m/grammar-fix')->data();
        $desk->check('grammar','one list of styles',$status['available'] && $status['styles'] === $app['styles'] && $status['max_length'] === $app['max_length']
            && array_column($status['styles'],'id') === array_keys(Styles::all()));
        foreach (array_keys(Styles::all()) as $style) {
            $this->memory->state->http = static fn () => new HttpResult(200, '{"content":[{"type":"text","text":"Hello, '.$style.'."}]}');
            $fromApp = $phone('POST','/m/grammar-fix/fix',['text'=>'helo','style'=>$style])->data();
            $appSent = end($this->memory->state->requests);
            $fromWeb = $desk->post('grammar',['text'=>'helo','style'=>$style]);
            $webSent = end($this->memory->state->requests);
            $desk->check('grammar',$style.' same request and answer',$fromWeb === ['status'=>'success'] + $fromApp && $webSent === $appSent && $fromWeb['changed']);
        }
        $this->memory->state->http = static fn () => new HttpResult(200, '{"content":[{"type":"text","text":"All good."}]}');
        $desk->check('grammar','nothing to fix',$desk->post('grammar',['text'=>'All good.','style'=>'fix'])['changed'] === false);
        $most = str_repeat('é', Fixer::MAX_LENGTH);
        $desk->check('grammar','longest text',$desk->post('grammar',['text'=>$most,'style'=>'fix'])['status'] === 'success');
        $count = count($this->memory->state->requests);
        $app = $phone('POST','/m/grammar-fix/fix',['text'=>$most.'é'])->data()['error']['fields']['text'];
        $desk->check('grammar','one character more',$desk->post('grammar',['text'=>$most.'é'])['msg'] === $app && count($this->memory->state->requests) === $count);
    }

    /** Sign a test person in the way the app does and return their calls. */
    private function phone(): \Closure
    {
        $engine = app(Engine::class);
        $client = new Client();
        $device = 'device-ada-01';
        $as = ['device_name'=>'Phone','platform'=>'ios'];
        $data = $engine->handle($client->anonymous('POST','/auth/sign-in',['login'=>'ada@example.com','password'=>'a-long-password'] + $as,['X-Device'=>$device]))->data();
        if (isset($data['second_step'])) {
            $data = $engine->handle($client->anonymous('POST','/auth/verify',['challenge_id'=>$data['second_step']['challenge_id'],'code'=>$this->memory->lastCode()] + $as,['X-Device'=>$device]))->data();
        }
        return static fn (string $method, string $path, ?array $body = null) => $engine->handle($client->person($method, $path, $data['access_key'], $device, $body));
    }

    /** Empty, unknown and failed requests come back as sentences, and a refused one costs nothing. */
    private function refusals(Desk $desk): void
    {
        $count = count($this->memory->state->requests);
        foreach (['empty text'=>[], 'a list for a text'=>['text'=>['x']], 'an unknown style'=>['text'=>'x','style'=>'pirate']] as $case=>$input) {
            $answer = $desk->post('grammar',$input);
            $desk->check('grammar',$case,$answer['status'] === 'error' && $answer['msg'] !== '');
        }
        $desk->check('grammar','refusals ask no AI service',count($this->memory->state->requests) === $count);
        foreach ([401=>'key was refused', 429=>'busy', 599=>'could not be reached'] as $code=>$words) {
            $this->memory->state->http = static fn () => new HttpResult($code, '{}');
            $desk->check('grammar','service answers '.$code,str_contains($desk->post('grammar',['text'=>'helo'])['msg'],$words));
        }
        $key = HostAiKeys::for('anthropic');
        $desk->check('grammar','key only in the request',$key !== '' && end($this->memory->state->requests)['headers']['x-api-key'] === $key
            && !DB::table('activity_logs')->where('properties','like','%'.$key.'%')->exists());
    }

    /** Who, style, length and result are kept; the words are not. */
    private function records(Desk $desk): void
    {
        DB::table('users')->where('id',1)->update(['first_name'=>'Ada','last_name'=>'Staff']);
        $desk->as(1);
        DB::table('activity_logs')->where('log_name','ai_assist')->delete();
        $this->memory->state->http = static fn () => new HttpResult(200, '{"content":[{"type":"text","text":"Secret words."}]}');
        $desk->post('grammar',['text'=>'secret word','style'=>'formal']);
        $desk->post('grammar',['text'=>'Secret words.','style'=>'fix']);
        $rows = DB::table('activity_logs')->where('log_name','ai_assist')->orderBy('id')->get();
        $desk->check('grammar','one line each without the text',count($rows) === 2 && (int) $rows[0]->causer_id === 1
            && json_decode($rows[0]->properties,true) === ['by_user_name'=>'Ada Staff','style'=>'formal','characters'=>11,'result'=>'changed']
            && json_decode($rows[1]->properties,true)['result'] === 'nothing to fix' && stripos(json_encode($rows),'secret') === false, true);
    }

    /** The switch, View As and the panel switch decide where the button is, and direct requests follow. */
    private function switches(Desk $desk): void
    {
        $desk->switches(['panel'=>false]);
        $desk->check('grammar','stays without the reply panel',str_contains($this->script(),'GrammarPlugin') && !str_contains($this->script(),'_hbtAiBound'));
        $desk->switches(['panel'=>true]);
        foreach (['polish','model'] as $part) {
            $desk->switches([$part=>false]);
            $desk->check('grammar',$part.' switch hides it',!str_contains($this->script(),'GrammarPlugin'));
            $desk->rejects('grammar',$part.' switch refuses it',403,fn () => $desk->post('grammar',['text'=>'x']));
            $desk->switches([$part=>true]);
        }
        session()->put('hexacore_view_as',2);
        $desk->check('grammar','View As hides it',!str_contains($this->script(),'GrammarPlugin'),true);
        $desk->rejects('grammar','View As refuses it',403,fn () => $desk->post('grammar',['text'=>'x']),true);
        session()->forget('hexacore_view_as');
        $route = app('router')->getRoutes()->getByName('hexaweb.ai.grammar.fix');
        $desk->check('grammar','limited per minute',in_array('throttle:20,1',$route->gatherMiddleware(),true));
        $desk->rejects('grammar','polish address is gone',404,fn () => $desk->post('polish',['text'=>'x']));
    }

    /** What the page's own script hook prints for the signed-in person. */
    private function script(): string
    {
        ob_start();
        (new Scripts())->render();
        return ob_get_clean();
    }
}
