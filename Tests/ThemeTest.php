<?php
/** Render the real panel and local styles in offline Chrome with simulated replies. */
namespace Modules\HexawebAIAssist\Tests;

use Modules\Themes\Look\Themes;

/** Render the real panel and local styles in offline Chrome with simulated replies. */
final class ThemeTest
{
    /** Use the installed Core aliases, Themes palettes, jQuery and editor JavaScript without networking. */
    public function run(Desk $desk, string $panel, string $script): void
    {
        $root = dirname(__DIR__,3);
        $themePath = $root.'/Modules/Themes';
        $themes = new Themes((require $themePath.'/Config/themes.php')['themes']);
        $styles = ['standard'=>''];
        $base = file_get_contents($themePath.'/Public/css/colors.css').file_get_contents($themePath.'/Public/css/interface.css');
        // Summary: collect every theme's colors for the browser check.
        // Issue: Themes 2.3.0 writes the colors of a theme it is handed, no longer of a theme's name, so this check stopped.
        // Solution: hand over the theme itself. Test: the browser checks of this file run again.
        foreach ($themes->all() as $id => $theme) {
            $styles[$id] = $themes->colors($theme).$base.file_get_contents($themePath.'/Public/css/'.$id.'.css');
        }
        $core = file_get_contents($root.'/Modules/HexaCore/Public/css/theme.css');
        $panel = preg_replace('/<link[^>]*>/i','',$panel);
        $page = '<!doctype html><html><head><meta charset="utf-8">'
            .'<meta http-equiv="Content-Security-Policy" content="default-src &#39;none&#39;; style-src &#39;unsafe-inline&#39;; script-src &#39;unsafe-inline&#39;">'
            .'<style id="theme"></style><style>'.$core.'</style></head><body><div id="conv-layout">'
            .'<form><textarea id="body">Draft</textarea><div class="btn-group-send"></div></form>'
            .$panel.'</div><script>'.file_get_contents($root.'/public/js/jquery.js').'</script>'
            .'<script>const palettes='.json_encode($styles,JSON_HEX_TAG).';</script>'
            .'<script>'.file_get_contents(__DIR__.'/browser/setup.js').'</script>'
            .'<script>'.$script.'</script><script>'.file_get_contents(__DIR__.'/browser/check.js').'</script></body></html>';
        $file = $desk->compiled.'/editor.html';
        file_put_contents($file,$page);
        foreach ([1440,900] as $width) {
            $command = ['google-chrome','--headless','--disable-gpu','--disable-background-networking',
                '--disable-component-update','--no-first-run','--disable-dev-shm-usage',
                '--window-size='.$width.',900','--virtual-time-budget=3000','--dump-dom','file://'.$file];
            $process = proc_open($command,[1=>['pipe','w'],2=>['pipe','w']],$pipes);
            $dom = stream_get_contents($pipes[1]);
            $error = stream_get_contents($pipes[2]);
            fclose($pipes[1]);
            fclose($pipes[2]);
            if (proc_close($process) !== 0) {
                throw new \RuntimeException('Chrome failed: '.substr($error,0,400));
            }
            preg_match('/data-error="([^"]*)"/',$dom,$reason);
            $desk->check('browser',$width.' no JavaScript errors '.($reason[1] ?? ''), empty($reason[1]));
            foreach ($styles as $theme=>$unused) {
                foreach (['light','dark'] as $mode) {
                    $name = $theme.'-'.$mode;
                    $desk->check('browser',$width.' '.$name.' '.($reason[1] ?? ''),str_contains($dom,'data-'.$name.'="ok"'));
                }
            }
            $desk->check('browser',$width.' staff failure hint and untouched draft',str_contains($dom,'data-hint="ok"'));
            $desk->check('browser',$width.' controls and two offline POST requests '.($reason[1] ?? ''),str_contains($dom,'data-actions="ok"'));
        }
    }
}
