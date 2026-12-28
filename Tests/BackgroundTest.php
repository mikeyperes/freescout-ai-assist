<?php
/** Test background processing using synthetic ownership, a small batch and the shared quota. */
namespace Modules\HexawebAIAssist\Tests;

use App\Option;
use Illuminate\Support\Facades\DB;
use Modules\HexawebAIAssist\Console\AnalyzeTickets;
use Modules\HexawebAIAssist\Settings\Validation;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\BufferedOutput;

/** Test background processing using synthetic ownership, a small batch and the shared quota. */
final class BackgroundTest
{
    /** Run the actual command with a fixed small batch in the isolated application. */
    private function execute(int $batch): int
    {
        $command = new AnalyzeTickets();
        $command->setLaravel(app());
        return $command->run(new ArrayInput(['--batch'=>$batch]), new BufferedOutput());
    }

    /** Ensure disabled owners, invalid limits and disabled runs cannot spend requests. */
    public function run(Desk $desk): void
    {
        $desk->check('background','off',$this->execute(1)===0 && $desk->mock->count()===0);
        $desk->switches(['background'=>true, 'rank'=>true],['daily_limit'=>'5']);
        $desk->check('background','missing owner refused',$this->execute(1)===1);
        (new Validation())->saved('admin',null,['parts'=>['background'=>true]]);
        unset(Option::$cache['hexawebaiassist_background_owner']);
        $desk->check('background','unbounded batch refused',$this->execute(101)===1);
        DB::table('conversations')->where('id',3)->update(['updated_at'=>now()]);
        $desk->answer('{"priority":2,"summary":"Scheduled"}');
        $desk->check('background','one scheduled request',$this->execute(1)===0
            && DB::table('ai_ticket_insights')->where('conversation_id',3)->value('summary')==='Scheduled'
            && DB::table('ai_analysis_days')->value('attempts')===5);
        $desk->switches(['background'=>false, 'rank'=>false],['daily_limit'=>'0']);
    }
}
