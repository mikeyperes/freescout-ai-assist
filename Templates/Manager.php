<?php
/** Validate shared template changes and protect built-in entries. */
namespace Modules\HexawebAIAssist\Templates;

use Modules\HexaCore\Core\Core;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Modules\HexawebAIAssist\Settings\Features;

/** Validate shared template changes and protect built-in entries. */
final class Manager
{
    /** Validate field sizes before writing and never trust a submitted creator or scope. */
    public function save(Request $request): void
    {
        Core::access()->requireAdmin();
        abort_unless(Features::on('templates'), 403);
        foreach (['name'=>255, 'description'=>500, 'instructions'=>65535, 'prompt'=>65535, 'subject_template'=>500] as $key=>$limit) {
            $value = $request->input($key) ?? '';
            abort_unless(is_string($value) && strlen($value) <= $limit, 422);
        }
        abort_unless(in_array($request->input('scope', 'all'), ['all','admin'], true), 422);
        $id = $request->input('id');
        abort_if($id && !filter_var($id, FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]), 422);
        $name            = trim($request->input('name') ?? '');
        $prompt          = trim($request->input('prompt') ?? '');
        $desc            = trim($request->input('description') ?? '');
        $instructions    = trim($request->input('instructions') ?? '');
        $subjectTemplate = trim($request->input('subject_template') ?? '');
        $scope           = in_array($request->input('scope'), ['all', 'admin']) ? $request->input('scope') : 'all';
        abort_if($name === '' || $prompt === '', 422);
        $data = [
            'name'             => $name,
            'description'      => $desc ?: null,
            'prompt'           => $prompt,
            'instructions'     => $instructions ?: null,
            'subject_template' => $subjectTemplate ?: null,
            'provider'         => 'any',
            'scope'            => $scope,
            'updated_at'       => now(),
        ];
        if ($id) {
            $this->editable((int) $id)->update($data);
        } else {
            DB::table('ai_assist_templates')->insert($data + ['is_builtin'=>0, 'sort_order'=>99,
                'created_by'=>auth()->id(), 'created_at'=>now()]);
        }
    }

    /** Allow only custom templates to be deleted. */
    public function delete(int $id): void
    {
        Core::access()->requireAdmin();
        abort_unless(Features::on('templates'), 403);
        $this->editable($id)->delete();
    }

    /** Constrain both the check and the write. */
    private function editable(int $id)
    {
        $query = DB::table('ai_assist_templates')->where('id',$id)->where('is_builtin',0);
        abort_unless($id > 0 && $query->exists(), 404);
        return $query;
    }
}
