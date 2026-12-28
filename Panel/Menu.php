<?php
/** Show administration links only to authorized staff. */
namespace Modules\HexawebAIAssist\Panel;

use Modules\HexaCore\Core\Core;
use Modules\HexawebAIAssist\Settings\Features;

/** Show administration links only to authorized staff. */
final class Menu
{
    /** Suppress the menu until the shared module is enabled. */
    public function render(): void
    {
        try {
            Core::access()->requireAdmin();
        } catch (\Throwable) {
            return;
        }
        if (!Core::enabled(Features::ID)) {
            return;
        }
        $items = ['settings'=>'Settings'];
        foreach (['templates'=>'Templates','logs'=>'Logs'] as $part => $label) {
            if (Features::on($part)) {
                $items[$part] = $label;
            }
        }
        echo view('hexawebaiassist::panel.menu', compact('items'))->render();
    }
}
