<?php
/** Share scope checks between the list, previews and template actions. */
namespace Modules\HexawebAIAssist\Templates;

use Modules\HexaCore\Core\Core;
use Illuminate\Support\Facades\DB;

/** Share scope checks between the list, previews and template actions. */
final class Catalog
{
    /** Apply access restrictions before selection or pagination. */
    public static function visible()
    {
        $query = DB::table('ai_assist_templates')->orderByDesc('is_builtin')->orderBy('sort_order')->orderBy('name');
        if (!Core::access()->user()->isAdmin()) {
            $query->where(static fn ($scope) => $scope->where('scope','all')->orWhereNull('scope'));
        }
        return $query;
    }

    /** Return only fields the local preview needs. */
    public static function detail(object $item): array
    {
        return ['name'=>$item->name, 'prompt'=>$item->prompt, 'instructions'=>$item->instructions ?? '',
            'desc'=>$item->description ?? '', 'subject_template'=>$item->subject_template ?? ''];
    }

    /** A guessed administrator template ID must not disclose its instructions. */
    public static function get(int $id): object
    {
        $template = self::visible()->where('id', $id)->first();
        abort_unless($template, 404);
        return $template;
    }
}
