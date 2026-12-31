<?php
/** Exercise the real inbox endpoints with synthetic tickets and stored insights only. */
namespace Modules\HexawebAIAssist\Tests;

use App\Conversation;
use App\Option;
use Illuminate\Support\Facades\DB;
use Modules\HexawebAIAssist\Insights\Columns;
use Modules\HexawebAIAssist\Insights\Policy;

/** Verify the SQL cost of the page listener independently of the inbox's own queries. */
final class InboxPageTest
{
    /** Isolate the large fixture and keep later editor tests on their original settings. */
    public function run(Desk $desk): void
    {
        $desk->as(1);
        $lastRequest = $desk->mock->getLastRequest();
        $attempts = DB::table('ai_analysis_days')->sum('attempts');
        DB::beginTransaction();
        try {
            $tickets = $this->seed();
            $this->disabled($desk, $tickets);
            $desk->switches(['rank'=>true, 'summary'=>true], ['daily_limit'=>'10']);
            $this->standalone($desk, $tickets->first());
            $this->page($desk, 'list', '/master-inbox');
            Option::set('masterinbox_refresh', '1');
            Option::$cache = [];
            $this->page($desk, 'refresh', '/master-inbox/refresh');
            $this->page($desk, 'View As', '/master-inbox?view_as=2');
            $this->page($desk, 'View As refresh', '/master-inbox/refresh');
            $desk->check('inbox', 'page reads never request or reserve analysis',
                $lastRequest === $desk->mock->getLastRequest()
                && $attempts === DB::table('ai_analysis_days')->sum('attempts'), true);
        } finally {
            DB::rollBack();
            Option::$cache = [];
            session()->forget('masterinbox_view_as');
            $desk->request('/');
        }
    }

    /** Fill one visible page with current assessments, bypassing model and delivery code. */
    private function seed(): \Illuminate\Support\Collection
    {
        $boundary = Conversation::max('id');
        $ticket = ['mailbox_id'=>1, 'user_id'=>2, 'state'=>Conversation::STATE_PUBLISHED,
            'status'=>Conversation::STATUS_ACTIVE, 'created_at'=>now(), 'subject'=>'Fixture'];
        DB::table('conversations')->insert(array_fill(0, 50, $ticket));
        $rows = Conversation::where('id', '>', $boundary)->get();
        foreach ($rows as $row) {
            DB::table('ai_ticket_insights')->insert(['conversation_id'=>$row->id, 'revision'=>'fixture',
                'state'=>'ready', 'ticket_version'=>Policy::version($row), 'priority'=>4, 'summary'=>'Stored insight']);
        }
        return $rows;
    }

    /** Exercise the registered listener after switching off both columns and scheduling. */
    private function disabled(Desk $desk, $tickets): void
    {
        $desk->switches(['rank'=>false, 'summary'=>false, 'background'=>false]);
        $columns = \Eventy::filter('masterinbox.columns', [], []);
        DB::flushQueryLog();
        DB::enableQueryLog();
        try {
            \Eventy::action('masterinbox.page_loaded', $tickets, []);
            $desk->check('inbox', 'disabled page listener executes zero SQL',
                !isset($columns['ai_priority']) && !isset($columns['ai_summary']) && DB::getQueryLog() === [], true);
        } finally {
            DB::disableQueryLog();
        }
    }

    /** Verify a standalone ticket and a missing assessment each need only one lookup. */
    private function standalone(Desk $desk, Conversation $ticket): void
    {
        // Resolve feature switches before counting cell reads, just as the host does.
        $columns = (new Columns())->definitions([], []);
        $summary = $columns['ai_summary']['value'];
        $badge = $columns['ai_priority']['value'];
        $missing = clone $ticket;
        $missing->id = Conversation::max('id') + 1;
        DB::flushQueryLog();
        DB::enableQueryLog();
        try {
            $desk->check('inbox', 'standalone columns share a single lookup',
                $summary($ticket, []) === 'Stored insight'
                && $badge($ticket, [])[0]['label'] === 'Urgent' && count(DB::getQueryLog()) === 1);
            $desk->check('inbox', 'standalone missing result is cached',
                $summary($missing, []) === '' && $badge($missing, []) === []
                && count(DB::getQueryLog()) === 2);
        } finally {
            DB::disableQueryLog();
        }
    }

    /** Count every insight read through the last rendered row of each GET request. */
    private function page(Desk $desk, string $label, string $path): void
    {
        DB::flushQueryLog();
        DB::enableQueryLog();
        try {
            $response = $desk->visit($path);
            $reads = array_filter(DB::getQueryLog(), static fn ($entry) =>
                str_contains($entry['query'], 'ai_ticket_insights'));
        } finally {
            DB::disableQueryLog();
        }
        $html = $response->getContent();
        if ($path === '/master-inbox/refresh') {
            $parts = $response->getData(true)['parts'];
            $html = implode('', array_map(static fn ($id) => $parts['r'.$id], $parts['order']));
        }
        // Summary: count one visible summary for each of the 50 rows.
        // Issue: Master Inbox 2.0.0 also names the summary in the chip's title, so counting the words alone found 100.
        // Solution: count the text a person sees, between its tags. Test: the four inbox page checks run again.
        $desk->check('inbox', $label.' 50 priorities and summaries in one read',
            $response->getStatusCode() === 200 && count($reads) === 1
            && substr_count($html, 'title="Urgent"') === 50 && substr_count($html, '>Stored insight<') === 50, true);
    }
}
