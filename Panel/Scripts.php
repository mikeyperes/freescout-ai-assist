<?php
/** Emit page-specific JavaScript through the native nonce-protected hook. */
namespace Modules\HexawebAIAssist\Panel;

use Modules\HexaCore\Core\Core;
use Modules\HexawebAIAssist\Grammar\Correction;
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
            foreach (['editor','history','templates','compose','apply-template','import','preview','layout'] as $part) {
                readfile($folder.$part.'.js');
            }
            echo "\n})();\n";
        }
        if (Correction::offered()) {
            $this->grammar($folder.'grammar/');
        }
    }

    /** The Grammar button stands on its own, so it stays when the reply panel is switched off. */
    private function grammar(string $folder): void
    {
        // The file's own time in the address makes every browser take the new sheet after an update.
        $version = filemtime(__DIR__.'/../Public/css/grammar.css');
        $options = json_encode(['url'=>url('/hexaweb/ai/grammar'), 'token'=>csrf_token(),
            'css'=>asset('modules/'.Features::ID.'/css/grammar.css').'?v='.$version], JSON_HEX_TAG | JSON_THROW_ON_ERROR);
        echo "\n;(function ($, options) {\n'use strict';\nif (!$.summernote) return;\n";
        foreach (['text','changes','review','button'] as $part) {
            readfile($folder.$part.'.js');
        }
        echo "\n})(jQuery, ".$options.");\n";
    }
}
