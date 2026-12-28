<?php
/** Expose deliberate migration phases with counts only. */
namespace Modules\HexawebAIAssist\Console;

use Illuminate\Console\Command;
use Modules\HexawebAIAssist\Settings\Transfer;

/** Expose deliberate migration phases with counts only. */
final class MoveKeys extends Command
{
    protected $signature = 'ai-assist:keys {phase : activate, verify or retire}';
    protected $description = 'Transfer and verify existing provider keys without displaying their values';

    /** Print no exception text or credential-derived data. */
    public function handle(Transfer $transfer): int
    {
        try {
            $count = $transfer->run($this->argument('phase'));
            $this->info("Verified providers: ".$count);
            return 0;
        } catch (\Throwable) {
            $this->error('Credential verification failed. Transaction rolled back.');
            return 1;
        }
    }
}
