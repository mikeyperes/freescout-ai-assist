<?php
/** Serve the paginated template editor and its form actions. */
namespace Modules\HexawebAIAssist\Http\Controllers;

use Modules\HexaCore\Core\Core;
use Illuminate\Http\Request;
use Modules\HexawebAIAssist\Templates\Catalog;
use Modules\HexawebAIAssist\Templates\Manager;
use Modules\HexawebAIAssist\Settings\Features;

/** Serve the paginated template editor and its form actions. */
final class TemplatesController
{
    /** Keep the editor bounded regardless of catalog size. */
    public function templates()
    {
        Core::access()->requireAdmin();
        abort_unless(Features::on('templates'), 403);
        $providers = \Modules\HexawebAIAssist\Drivers\Catalog::presentation();
        $integrated = array_filter($providers, static fn ($item) => !$item['external']);
        return view('hexawebaiassist::admin.templates_manager', [
            'templates'=>Catalog::visible()->paginate(50), 'providers'=>$providers,
            'integratedUrl'=>$integrated ? reset($integrated)['url'] : null,
        ]);
    }

    /** Resolve a single preview using the same policy as template submission. */
    public function detail($id)
    {
        Core::access()->requireWrite();
        abort_unless(Features::on('panel') && Features::on('templates'), 403);
        return response()->json(Catalog::detail(Catalog::get((int) $id)))->header('Cache-Control','private, no-store');
    }

    /** Keep both normal posts and the inline save response. */
    public function templateSave(Request $request, Manager $manager)
    {
        $manager->save($request);
        if ($request->ajax()) {
            return response()->json(['status'=>'success']);
        }
        return redirect()->route('hexaweb.ai.templates')->with('flash_success_floating','Template saved.');
    }

    /** Delete only an explicitly selected template. */
    public function templateDelete(Request $request, Manager $manager)
    {
        abort_unless(filter_var($request->input('id'), FILTER_VALIDATE_INT), 422);
        $manager->delete((int) $request->input('id'));
        return redirect()->route('hexaweb.ai.templates')->with('flash_success_floating','Template deleted.');
    }
}
