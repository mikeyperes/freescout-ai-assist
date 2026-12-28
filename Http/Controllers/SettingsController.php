<?php
/** Keep settings, balances and connection tests behind administrator authorization. */
namespace Modules\HexawebAIAssist\Http\Controllers;

use Modules\HexaCore\Core\Core;
use Illuminate\Http\Request;
use Modules\HexawebAIAssist\Drivers\Catalog;
use Modules\HexawebAIAssist\Settings\Balances;
use Modules\HexawebAIAssist\Settings\Features;
use Modules\HexawebAIAssist\Settings\Preferences;

/** Keep settings, balances and connection tests behind administrator authorization. */
final class SettingsController
{
    /** Render the current key owner's links without showing a key. */
    public function settings(Preferences $preferences)
    {
        Core::access()->requireAdmin();
        abort_unless(Core::enabled(Features::ID), 403);
        return view('hexawebaiassist::admin.settings', $preferences->form());
    }

    /** Preserve format and provider options in their existing locations. */
    public function settingsSave(Request $request, Preferences $preferences)
    {
        abort_unless(Core::enabled(Features::ID), 403);
        $preferences->save($request);
        return redirect()->route('hexaweb.ai.settings')->with('flash_success_floating','AI Assist settings saved.');
    }

    /** Explicit billing refresh only, never on a page read. */
    public function refresh(Request $request, Balances $balances)
    {
        $id = $request->input('provider');
        abort_unless($id === null || is_string($id), 422);
        $message = $balances->refresh($id) ? 'Balance refreshed.' : 'Balance unavailable. Cached value retained.';
        return redirect()->route('hexaweb.ai.settings')->with('flash_success_floating', $message);
    }

    /** Test a selected integrated model only after an administrator requests it. */
    public function test(Request $request)
    {
        Core::access()->requireAdmin();
        $id = $request->input('provider');
        abort_unless(is_string($id) && isset(Catalog::available()[$id]) && !Catalog::presentation()[$id]['external'], 403);
        try {
            Core::ask(Features::ID, 'Reply only with OK.', $id.'/'.Catalog::model($id));
            $message = 'Provider responded.';
        } catch (\Throwable) {
            $message = 'Connection failed.';
        }
        return redirect()->route('hexaweb.ai.settings')->with('flash_success_floating', $message);
    }
}
