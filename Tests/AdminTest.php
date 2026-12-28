<?php
/** Check administration access, validation, history and large template catalogs. */
namespace Modules\HexawebAIAssist\Tests;

use App\Conversation;
use Illuminate\Support\Facades\DB;
use Modules\HexawebAIAssist\Settings\Validation;

/** Check administration access, validation, history and large template catalogs. */
final class AdminTest
{
    /** Render management pages and reject unauthorized direct requests. */
    public function run(Desk $desk): void
    {
        $base = '/hexaweb/ai/';
        $desk->as(2);
        $desk->rejects('access','user cannot clear history',403,fn ()=>$desk->visit($base.'logs/clear','POST'),true);
        foreach (['settings','templates','logs'] as $path) {
            $desk->rejects($path,'non-admin',403,fn ()=>$desk->visit($base.$path),true);
        }
        $desk->as(1);
        $desk->rejects('settings','bad provider',422,fn ()=>$desk->visit($base.'settings','POST',['default_provider'=>'unknown']));
        $desk->rejects('templates','invalid draft',422,fn ()=>$desk->visit($base.'templates/save','POST',['name'=>'x']));
        $desk->rejects('templates','built-in protected',404,fn ()=>$desk->visit($base.'templates/delete','POST',['id'=>1]));
        $desk->rejects('logs','invalid filter',422,fn ()=>$desk->visit($base.'logs?provider[]=bad'));
        $desk->visit($base.'templates/save','POST',['name'=>'Internal','prompt'=>'Internal only','scope'=>'admin']);
        $id = DB::table('ai_assist_templates')->where('name','Internal')->value('id');
        $desk->as(2);
        $desk->rejects('templates','admin ID hidden',404,fn ()=>$desk->post('template',['template_id'=>$id]));
        $desk->rejects('templates','private preview denied',404,fn ()=>$desk->visit($base.'templates/'.$id),true);
        $desk->as(1);
        $desk->visit($base.'templates/delete','POST',['id'=>$id]);
        $desk->check('templates','custom removal',!DB::table('ai_assist_templates')->where('id',$id)->exists(),true);
        $desk->visit($base.'settings','POST',['default_provider'=>'claude','format_instructions'=>'Brief']);
        $desk->check('settings','format persisted',\Option::get('ai_assist.format_instructions')==='Brief',true);
        $desk->check('settings','invalid limit',!(new Validation())->validate('admin',null,['fields'=>['daily_limit'=>'-1']]));
        $desk->check('settings','invalid models',!(new Validation())->validate('admin',null,['fields'=>['gpt_models'=>'<tag>']]));
        $desk->check('settings','invalid pricing',!(new Validation())->validate('admin',null,['fields'=>['rates'=>'{"sample":[-1,0]}']]));
        $desk->switches([],['rates'=>'{"sample":[2,6]}']);
        $desk->check('settings','custom pricing',\Modules\HexawebAIAssist\Logs\Pricing::cost('sample',1000,1000)===0.008);
        foreach (range(1,10) as $page) {
            $templates = $logs = [];
            foreach (range(1,100) as $row) {
                $templates[] = ['name'=>'Page '.$page.' row '.$row, 'prompt'=>'Example'];
                $logs[] = ['action'=>'compose', 'status'=>'success', 'user_email'=>'', 'provider'=>'claude'];
            }
            DB::table('ai_assist_templates')->insert($templates);
            DB::table('ai_request_logs')->insert($logs);
        }
        $editor = new \Modules\HexawebAIAssist\Panel\Editor();
        $data = $editor->data(['claude'=>'Claude'],1);
        $settings = json_decode($data['config'],true);
        $desk->check('templates','bounded prompt preload',count($settings['templates'])===25 && $data['groups']->flatten()->count()>=1000);
        $last = DB::table('ai_assist_templates')->max('id');
        $desk->check('templates','remaining previews on demand',json_decode($desk->visit($base.'templates/'.$last)->getContent(),true)['prompt']==='Example',true);
        foreach (['settings'=>'AI Settings','templates'=>'AI Templates','logs'=>'AI Request Logs'] as $path=>$label) {
            $page = $desk->visit($base.$path)->getContent();
            $desk->check($path,'management page',str_contains($page,$label),true);
            if ($path === 'logs') {
                $desk->check('logs','newest 200 only',substr_count($page,'data-log-id="')===200);
            }
            if ($path === 'templates') {
                $desk->check('templates','bounded catalog',substr_count($page,'class="hbt-edit-form"')<=50 && str_contains($page,'page=2'));
            }
        }
        ob_start();
        \Eventy::action('conversation.after_threads',Conversation::findOrFail(1));
        $history = ob_get_clean();
        $desk->check('logs','ticket history and costs',str_contains($history,'hbt-conv-logs') && str_contains($history,'Session cost:'),true);
        $desk->switches(['logs'=>false,'templates'=>false]);
        foreach (['templates','logs'] as $part) {
            $desk->rejects($part,'administration off',403,fn ()=>$desk->visit($base.$part));
        }
        $desk->switches(['logs'=>true,'templates'=>true]);
    }
}
