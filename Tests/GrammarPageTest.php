<?php
/** Use the Grammar button in offline Chrome, in FreeScout's own editor, with the installed styles and themes. */
namespace Modules\HexawebAIAssist\Tests;

use Modules\Themes\Look\Themes;

/** Use the Grammar button in offline Chrome, in FreeScout's own editor, with the installed styles and themes. */
final class GrammarPageTest
{
    /** Every width runs every case; the browser writes one attribute for each result. */
    public function run(Desk $desk, string $script): void
    {
        $file = $desk->compiled.'/grammar.html';
        file_put_contents($file, $this->page($script));
        foreach ([1440, 1024, 500] as $width) {
            $dom = $this->open($file, $width);
            preg_match_all('/<li data-ok="(yes|no)">([^<]*)<\/li>/', $dom, $results, PREG_SET_ORDER);
            if (!$results || !str_contains($dom, 'data-finished="yes"')) {
                throw new \RuntimeException('Grammar page did not finish at '.$width.': '.substr(strip_tags($dom), -400));
            }
            foreach ($results as [, $ok, $name]) {
                $desk->check('grammar page', $width.' '.html_entity_decode($name), $ok === 'yes');
            }
        }
    }

    /** One page with the real editor, FreeScout's sheets, every theme and the module's script. No request can leave it. */
    private function page(string $script): string
    {
        $root = dirname(__DIR__, 3);
        $read = static fn (string $path): string => file_get_contents($root.'/'.$path);
        $config = require $root.'/Modules/Themes/Config/themes.php';
        $themes = new Themes($config['themes']);
        $night = $config['standard_night'];
        $looks = ['standard'=>'', 'standard night'=>$themes->colors(['light'=>$night, 'dark'=>$night]).$read('Modules/Themes/Public/css/colors.css').$read('Modules/Themes/Public/css/standard.css')];
        foreach ($themes->all() as $id => $theme) {
            $looks[$id] = $themes->colors($theme).$read('Modules/Themes/Public/css/colors.css').$read('Modules/Themes/Public/css/interface.css').$read('Modules/Themes/Public/css/'.$id.'.css');
        }
        $scripts = '';
        foreach ([$read('public/js/jquery.js'), $read('public/js/bootstrap.js'), $read('public/js/summernote/summernote.js'),
            'const looks='.json_encode($looks, JSON_HEX_TAG).';', $read('Modules/HexawebAIAssist/Tests/browser/grammar-setup.js'),
            $script, $read('Modules/HexawebAIAssist/Tests/browser/grammar.js')] as $part) {
            $scripts .= '<script>'.str_ireplace('</script', '<\/script', $part).'</script>';
        }
        return '<!doctype html><html><head><meta charset="utf-8"><meta http-equiv="Content-Security-Policy" content="default-src &#39;none&#39;; '
            .'style-src &#39;unsafe-inline&#39;; script-src &#39;unsafe-inline&#39;"><style>'.$read('public/css/bootstrap.css').$read('public/css/style.css')
            .$read('public/js/summernote/summernote.css').'</style><style id="look"></style><style>'.$read('Modules/HexawebAIAssist/Public/css/grammar.css')
            .'</style></head><body class="ht"><ol id="results"></ol><div class="conv-reply-body"><textarea id="body"></textarea></div>'
            .'<div class="thread"><textarea class="thread-editor"></textarea></div>'.$scripts.'</body></html>';
    }

    /** Load the page once and return it as the scripts left it. */
    private function open(string $file, int $width): string
    {
        $command = ['google-chrome','--headless','--disable-gpu','--disable-background-networking','--disable-component-update','--no-first-run',
            '--disable-dev-shm-usage','--window-size='.$width.',900','--virtual-time-budget=8000','--dump-dom','file://'.$file];
        $process = proc_open($command, [1=>['pipe','w'], 2=>['file','/dev/null','w']], $pipes);
        $dom = stream_get_contents($pipes[1]);
        fclose($pipes[1]);
        proc_close($process);
        return $dom;
    }
}
