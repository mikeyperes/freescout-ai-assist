<?php
/** Render stored inbox badges and summaries using one page query. */
namespace Modules\HexawebAIAssist\Insights;

use Illuminate\Support\Facades\DB;
use Modules\HexawebAIAssist\Settings\Features;

/** Render stored inbox badges and summaries using one page query. */
final class Columns
{
    private array $items = [];
    private ?object $page = null;
    private const RANKS = [1=>['Low','mi-tone-1'], 2=>['Normal','mi-tone-2'],
        3=>['High','mi-tone-3'], 4=>['Urgent','mi-tone-4']];

    /** Prime the current page including read-only perspectives and refresh fragments. */
    public function prime($view): void
    {
        if (!Policy::visible()) {
            return;
        }
        $page = $view->getData()['conversations'] ?? [];
        if (is_object($page)) {
            if ($this->page === $page) {
                return;
            }
            $this->page = $page;
        }
        $ids = [];
        foreach ($page as $ticket) {
            if (!array_key_exists($ticket->id, $this->items)) {
                $ids[] = $ticket->id;
            }
        }
        if ($ids) {
            $this->load($ids);
        }
    }

    /** Reserve a null entry for rows without an assessment. */
    public function load(array $ids): void
    {
        foreach (array_chunk($ids, 250) as $chunk) {
            $this->items += array_fill_keys($chunk, null);
            foreach (DB::table('ai_ticket_insights')->whereIn('conversation_id',$chunk)->where('state','ready')->get() as $row) {
                $this->items[$row->conversation_id] = $row;
            }
        }
    }

    /** The inbox supplies scoped tickets, escaping and badge markup. */
    public function definitions(array $columns, array $context): array
    {
        if (Features::on('rank')) {
            $columns['ai_priority'] = ['label'=>__('Priority'), 'value'=>[$this,'badge']];
        }
        if (Features::on('summary')) {
            $columns['ai_summary'] = ['label'=>__('Summary'), 'value'=>[$this,'summary']];
        }
        return $columns;
    }

    /** Refuse stale results after ticket changes. */
    private function current(object $ticket): ?object
    {
        $row = $this->items[$ticket->id] ?? null;
        return $row && $row->ticket_version === Policy::version($ticket) ? $row : null;
    }

    /** Return a named tone and text, never HTML. */
    public function badge(object $ticket, array $context): array
    {
        $rank = self::RANKS[$this->current($ticket)?->priority] ?? null;
        return $rank ? [['label'=>__($rank[0]),'tone'=>$rank[1]]] : [];
    }

    /** Empty values remain hidden on phones. */
    public function summary(object $ticket, array $context): string
    {
        return $this->current($ticket)?->summary ?? '';
    }

    /** Add a single-ticket POST only when an actor can request analysis. */
    public function actions(array $actions, object $ticket, array $context): array
    {
        if (empty($context['view_as_id']) && Policy::limit() && !$this->current($ticket)) {
            $actions['ai_analyze'] = ['label'=>__('Analyze ticket'), 'url'=>route('hexaweb.ai.analyze', ['id'=>$ticket->id])];
        }
        return $actions;
    }
}
