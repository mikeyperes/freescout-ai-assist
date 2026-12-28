<?php
/** Check quota accounting, stale responses, visibility and batched column loading. */
namespace Modules\HexawebAIAssist\Tests;

use App\Conversation;
use Illuminate\Support\Facades\DB;
use Modules\HexawebAIAssist\Insights\Analyze;
use Modules\HexawebAIAssist\Insights\Assessment;
use Modules\HexawebAIAssist\Insights\Columns;
use Modules\HexawebAIAssist\Insights\Policy;
use Modules\HexawebAIAssist\Insights\Reservations;

/** Check quota accounting, stale responses, visibility and batched column loading. */
final class InsightTest
{
    /** Emulate competing workers using independent reservation objects against the same database. */
    public function run(Desk $desk): void
    {
        $analysis = app(Analyze::class);
        $columns = new Columns();
        $desk->check('insights','default off',$columns->definitions([],[])===[] && $analysis->ticket(1)==='off');
        $desk->switches(['rank'=>true, 'summary'=>true], ['daily_limit'=>'0']);
        $desk->check('insights','zero ceiling',$analysis->ticket(1)==='off' && DB::table('ai_analysis_days')->count()===0);
        $desk->switches([], ['daily_limit'=>'2']);
        $desk->as(2);
        $desk->rejects('insights','outside mailbox',404,fn ()=>$analysis->ticket(4),true);
        $desk->as(1);
        session()->put('masterinbox_view_as',2);
        $desk->rejects('insights','View As',403,fn ()=>$analysis->ticket(1),true);
        session()->forget('masterinbox_view_as');
        $desk->rejects('insights','invalid rank',\UnexpectedValueException::class,
            fn ()=>Assessment::parse('{"priority":0,"summary":"Example"}'));
        $desk->rejects('insights','invalid summary',\UnexpectedValueException::class,
            fn ()=>Assessment::parse('{"priority":1,"summary":[]}'));
        (new \Modules\HexawebAIAssist\Providers\InboxHooks())->register();
        $registered = \Eventy::filter('masterinbox.columns', [], []);
        $desk->check('inbox','two registered columns',isset($registered['ai_priority'], $registered['ai_summary']), true);
        $desk->rejects('inbox','read-only action',403,fn ()=>$desk->visit('/hexaweb/ai/analyze/1','POST',['view_as'=>2]),true);
        $desk->answer('{"priority":4,"summary":"First\nline"}');
        $post = $desk->visit('/hexaweb/ai/analyze/1','POST');
        $desk->check('inbox','one POST for both fields',$post->isRedirect() && $desk->mock->count()===0
            && DB::table('ai_ticket_insights')->value('state')==='ready',true);
        $visible = Conversation::findOrFail(1);
        $page = new \Illuminate\Pagination\LengthAwarePaginator([$visible],1,50);
        $view = view('hexawebaiassist::theme',['conversations'=>$page]);
        app('events')->dispatch('composing: masterinbox::partials.row',[$view]);
        $desk->check('inbox','registered columns receive the page',
            $registered['ai_summary']['value']($visible,[])==='First line'
            && $registered['ai_priority']['value']($visible,[])[0]['label']==='Urgent',true);
        $desk->check('inbox','inbox opening never sends',DB::table('ai_analysis_days')->value('attempts')===1);
        $actions = \Eventy::filter('masterinbox.row_actions',[],Conversation::findOrFail(2),['view_as_id'=>0]);
        $desk->check('inbox','row action points to guarded URL',str_ends_with($actions['ai_analyze']['url'],'/hexaweb/ai/analyze/2'),true);
        $desk->check('inbox','read-only action hidden',\Eventy::filter('masterinbox.row_actions',[],$visible,['view_as_id'=>2])===[],true);
        $desk->check('insights','no second call', $analysis->ticket(1)==='skipped'
            && DB::table('ai_analysis_days')->value('attempts')===1);
        $ticket = Conversation::findOrFail(1);
        $columns->load(range(1,1000));
        $definitions = $columns->definitions([],[]);
        $desk->check('insights','one-line summary and rank',count($definitions)===2
            && $columns->summary($ticket,[])==='First line' && $columns->badge($ticket,[])[0]['label']==='Urgent');
        DB::connection()->enableQueryLog();
        DB::connection()->flushQueryLog();
        foreach (range(1,1000) as $number) {
            $row = clone $ticket;
            $row->id = $number;
            $columns->badge($row,[]);
            $columns->summary($row,[]);
        }
        $desk->check('insights','1000 rendered rows, zero queries or calls',DB::connection()->getQueryLog()===[]
            && $desk->mock->count()===0);
        DB::connection()->disableQueryLog();
        DB::table('conversations')->where('id',1)->update(['subject'=>'Changed']);
        $desk->check('insights','stale hidden',$columns->summary(Conversation::findOrFail(1),[])==='');
        $desk->answer('malformed');
        $desk->check('insights','failed attempt charged once',$analysis->ticket(1)==='failed'
            && $analysis->ticket(1)==='skipped' && DB::table('ai_analysis_days')->value('attempts')===2);
        $desk->check('insights','daily ceiling',$analysis->ticket(2)==='skipped');
        $stamp = Policy::version(Conversation::findOrFail(2));
        $a = new Reservations();
        $b = new Reservations();
        $desk->check('insights','overlapping reservation rejected',$a->take(2,'a',$stamp,4) && !$b->take(2,'a',$stamp,4));
        DB::table('conversations')->where('id',2)->update(['subject'=>'New subject']);
        $desk->check('insights','stale reservation denied',!$b->take(2,'b',$stamp,4));
        $desk->check('insights','late response discarded',$b->take(2,'b',Policy::version(Conversation::findOrFail(2)),4) && !$a->finish(2,'a',null));
        $desk->switches(['rank'=>false]);
        $desk->check('insights','summary only',array_keys($columns->definitions([],[]))===['ai_summary']);
        $desk->switches(['rank'=>true,'summary'=>false]);
        $desk->check('insights','rank only',array_keys($columns->definitions([],[]))===['ai_priority']);
        $desk->switches(['rank'=>false]);
        $desk->rejects('inbox','switched off route',403,fn ()=>$desk->visit('/hexaweb/ai/analyze/1','POST'),true);
        (new BackgroundTest())->run($desk);
    }
}
