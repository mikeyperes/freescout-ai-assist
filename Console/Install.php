<?php
/** Install only the tables owned by this module. */
namespace Modules\HexawebAIAssist\Console;

use Illuminate\Console\Command;
use Modules\HexawebAIAssist\Database\Migrations\EditorTables;
use Modules\HexawebAIAssist\Database\Migrations\InsightTables;

/** Install only the tables owned by this module. */
final class Install extends Command
{
    protected $signature = 'ai-assist:install {--insights-only}';
    protected $description = 'Install AI Assist tables without activating any features';

    /** An existing 1.0 desk already has the editor tables and templates. */
    public function handle(): int
    {
        if (!$this->option('insights-only')) {
            (new EditorTables())->install();
        }
        (new InsightTables())->install();
        $this->info('AI Assist tables ready.');
        return 0;
    }
}
