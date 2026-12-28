<?php
/** Emit page-specific JavaScript through the native nonce-protected hook. */
namespace Modules\HexawebAIAssist\Panel;

use Modules\HexaCore\Core\Core;
use Modules\HexawebAIAssist\Settings\Features;

/** Emit page-specific JavaScript through the native nonce-protected hook. */
final class Scripts
{
    /** Keep all editor helpers private to one invocation, even across partial renders. */
    public function render(): void
    {
        if (!auth()->check() || !Core::enabled(Features::ID)) {
            return;
        }
        $folder = __DIR__.'/../Public/js/';
        if (auth()->user()->isAdmin()) {
            readfile($folder.'menu.js');
            if (Features::on('logs')) {
                readfile($folder.'conversation.js');
            }
            foreach (['settings','templates','logs'] as $page) {
                if (request()->is('hexaweb/ai/'.$page)) {
                    readfile($folder.'admin-'.$page.'.js');
                }
            }
        }
        if (Features::on('panel')) {
            echo "\n;(function () {\n";
            foreach (['editor','history','templates','compose','apply-template','polish','import','preview','quick','layout'] as $part) {
                readfile($folder.$part.'.js');
            }
            echo "\n})();\n";
        }
    }
}
