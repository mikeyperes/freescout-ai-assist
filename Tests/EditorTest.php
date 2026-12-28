<?php
/** Drive the real guarded editor endpoints with offline provider responses. */
namespace Modules\HexawebAIAssist\Tests;

use App\Option;
use App\Thread;
use GuzzleHttp\Psr7\Response;
use Illuminate\Support\Facades\DB;
use Modules\HexawebAIAssist\Compose\Context;
use Modules\HexawebAIAssist\Drivers\Catalog;
use Modules\HexawebAIAssist\Settings\Features;

/** Drive the real guarded editor endpoints with offline provider responses. */
final class EditorTest
{
    /** Verify prompt boundaries, service selection, failures and metadata without sending a reply. */
    public function run(Desk $desk): void
    {
        foreach (range(1,30) as $number) {
            DB::table('threads')->insert(['conversation_id'=>1,'type'=>Thread::TYPE_MESSAGE,
                'state'=>Thread::STATE_PUBLISHED,'body'=>'Published '.$number]);
        }
        DB::table('threads')->insert(['conversation_id'=>1,'type'=>Thread::TYPE_MESSAGE,
            'state'=>Thread::STATE_DRAFT,'body'=>'Private draft']);
        $context = Context::messages(1);
        $desk->check('context','only ten published messages',substr_count($context,'Published') === 10 && !str_contains($context,'Private'));
        $inputs = ['compose'=>['prompt'=>'Answer'], 'template'=>['template_id'=>1,'extra'=>'Extra'], 'polish'=>['text'=>'Draft']];
        foreach ($inputs as $action=>$input) {
            $part = $action === 'template' ? 'templates' : $action;
            foreach (['claude','gpt'] as $id) {
                $data = $input + ['provider'=>$id, 'model'=>Catalog::model($id), 'conversation_id'=>1, 'context_mode'=>'threads'];
                $desk->answer('<commentary>Note</commentary><email>Reply</email><subject>Subject</subject>', $id);
                $response = $desk->post($action, $data);
                $desk->check($action,$id.' answer and usage',$response['_email'] === 'Reply' && $response['_cost'] > 0
                    && $response['_tokens'] === ['in'=>20,'out'=>10] && $response['_commentary'] === 'Note');
                $wire = json_decode((string) $desk->mock->getLastRequest()->getBody(),true);
                $desk->check($action,$id.' request shape', $wire['model'] === Catalog::model($id)
                    && $wire['messages'][0]['role'] === 'user'
                    && str_contains($wire['messages'][0]['content'], $action === 'polish' ? 'grammar' : 'Published 30'));
            }
            $desk->rejects($action,'invalid input',422,fn ()=>$desk->post($action,[]));
            $desk->rejects($action,'unknown model',422,fn ()=>$desk->post($action,$input+['model'=>'bad/model']));
            $desk->switches([$part=>false]);
            $desk->rejects($action,'disabled',403,fn ()=>$desk->post($action,$input));
            $desk->switches([$part=>true]);
            $desk->as(2);
            $desk->rejects($action,'outside mailbox',404,fn ()=>$desk->post($action,$input+['conversation_id'=>4]),true);
            $desk->as(1);
            session()->put('masterinbox_view_as',2);
            $desk->rejects($action,'read-only',403,fn ()=>$desk->post($action,$input),true);
            session()->forget('masterinbox_view_as');
        }
        $desk->rejects('context','invalid context',422,fn ()=>$desk->post('compose',['prompt'=>'x','context_mode'=>'invalid']));
        $desk->rejects('context','malformed ticket',422,fn ()=>$desk->post('compose',['prompt'=>'x','conversation_id'=>[1]]));
        $desk->check('logs','all six calls captured', DB::table('ai_request_logs')->count() === 6);
        $desk->check('preview','no model request',$desk->post('preview-prompt',['prompt'=>'Preview'])['status']==='success');
        $desk->switches(['gpt'=>false]);
        $desk->rejects('providers','provider off',403,fn ()=>$desk->post('compose',['prompt'=>'x','provider'=>'gpt']));
        $desk->switches(['gpt'=>true]);
        $desk->rejects('providers','unknown provider',403,fn ()=>$desk->post('compose',['prompt'=>'x','provider'=>'other']));
        $desk->mock->append(new Response(503, [], 'private service error'));
        $failed = $desk->post('compose',['prompt'=>'Answer']);
        $desk->check('providers','failure sanitized without retry',$failed['status']==='error'
            && !str_contains(json_encode($failed),'private service error') && $desk->mock->count() === 0);
        $desk->switches(['logs'=>false]);
        $desk->answer('Plain reply');
        $desk->check('logs','disabled history',$desk->post('compose',['prompt'=>'Answer'])['_email']==='Plain reply'
            && DB::table('ai_request_logs')->count() === 7);
        $desk->switches(['logs'=>true]);
        $desk->as(4);
        $desk->rejects('access','inactive staff',403,fn ()=>$desk->post('compose',['prompt'=>'Answer']),true);
        $desk->as(1);
    }
}
