<?php
/** Verify migration, billing, phone fallback and retirement with ephemeral credentials. */
namespace Modules\HexawebAIAssist\Tests;

use App\Module;
use App\Option;
use GuzzleHttp\Psr7\Response;
use Modules\HexawebAIAssist\Settings\Features;
use Modules\HexawebAIAssist\Settings\Transfer;
use Modules\HexawebAIAssist\Settings\Balances;
use Modules\HexawebAIAssist\Drivers\Credentials;
use Modules\HexawebAIAssist\Drivers\PhoneKeys;
use Modules\HexaCoreApi\Tickets\Writing\HostAiKeys;

/** Verify migration, billing, phone fallback and retirement with ephemeral credentials. */
final class TransferTest
{
    /** Prove compatibility through the actual phone reader and ensure no keys reach output. */
    public function run(Desk $desk): void
    {
        $transfer = new Transfer();
        $original = [];
        foreach (PhoneKeys::SERVICES as $id=>$service) {
            $original[$id] = HostAiKeys::for($service);
        }
        $desk->rejects('balances','legacy refresh denied',403,fn ()=>(new Balances())->refresh());
        $conflict = 'hexacore_vault_'.Features::ID.':gpt';
        Option::set($conflict,app('encrypter')->encryptString(bin2hex(random_bytes(18))));
        $desk->rejects('migration','different key refused',\LogicException::class,fn ()=>$transfer->run('activate'));
        $desk->check('migration','no partial import',!Option::where('name','hexacore_vault_'.Features::ID.':claude')->exists()
            && Option::where('name', Credentials::name('claude'))->exists(),true);
        Option::remove($conflict);
        Option::$cache = [];
        $desk->check('migration','two keys verified',$transfer->run('activate')===2 && !Features::legacy(),true);
        $desk->check('migration','repeat safe',$transfer->run('verify')===2,true);
        $desk->rejects('migration','premature deletion refused',\LogicException::class,fn ()=>$transfer->run('retire'));
        $desk->check('settings','integrated controls',str_contains($desk->visit('/hexaweb/ai/settings')->getContent(),'Refresh GPT balance'),true);
        $desk->visit('/hexaweb/ai/settings','POST', ['default_provider'=>'claude','claude_limit'=>1000,
            'gpt_limit'=>1000,'manual_balance'=>'19.50','gpt_system'=>'Brief']);
        $desk->check('settings','integrated saves', Option::get('gpt_assist.system_prompt')==='Brief'
            && Option::get('claude_assist.manual_balance')==='19.50',true);
        $desk->mock->append(new Response(200, [], '{"total_available":25}'));
        $desk->check('balances','GPT refresh',(new Balances())->refresh());
        $desk->check('balances','cached amount',Balances::cached()['gpt']['amount']==='25.00');
        $desk->mock->append(new Response(403, [], 'denied'));
        $desk->check('balances','restricted billing API keeps cache',!(new Balances())->refresh()
            && Balances::cached()['gpt']['amount']==='25.00');
        $desk->switches(['balances'=>false]);
        $desk->rejects('balances','disabled',403,fn ()=>(new Balances())->refresh());
        $desk->switches(['balances'=>true]);
        Module::setActive('hexawebclaudeassist', false);
        Module::setActive('hexawebgptassist', false);
        Module::clearModulesCache();
        $desk->check('migration','retirement verified',$transfer->run('retire')===2,true);
        Option::$cache = [];
        $grammar = json_decode($desk->visit('/hexaweb/ai/grammar')->getContent(), true);
        $desk->check('grammar','keeps its key once Core holds it',$grammar['available'] && hash_equals($original['claude'], HostAiKeys::for('anthropic')));
        Option::$cache = [];
        $desk->visit('/api/v3/m/grammar-fix');
        foreach (PhoneKeys::SERVICES as $id=>$service) {
            $desk->check('phone',$id.' fallback unchanged',!Option::where('name',Credentials::name($id))->exists()
                && $original[$id] !== '' && hash_equals($original[$id],HostAiKeys::for($service)),true);
            $desk->answer('Integrated reply',$id);
            $response = $desk->post('compose',['provider'=>$id,'prompt'=>'Answer']);
            $desk->check('providers',$id.' integrated',$response['text']==='Integrated reply'
                && !str_contains(json_encode($response),$original[$id])
                && !\DB::table('ai_request_logs')->where('request_json','like','%'.$original[$id].'%')->exists());
        }
        Option::remove(Features::OPTION);
        Option::$cache = [];
        $desk->check('installation','no legacy fallback on a fresh desk', !Features::on('panel') && !Features::on('rank'));
        $desk->rejects('installation','off blocks editor',403,fn ()=>$desk->post('compose',['prompt'=>'Answer']));
        $desk->rejects('installation','off blocks settings change',403,fn ()=>$desk->visit('/hexaweb/ai/settings','POST'));
    }
}
