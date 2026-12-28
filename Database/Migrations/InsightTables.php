<?php
/** Create independent ticket results and daily counters without touching ticket records. */
namespace Modules\HexawebAIAssist\Database\Migrations;

use Illuminate\Support\Facades\Schema;

/** Create independent ticket results and daily counters without touching ticket records. */
final class InsightTables
{
    /** Install outside the request path and allow a safe repeat. */
    public function install(): void
    {
        if (!Schema::hasTable('ai_ticket_insights')) {
            Schema::create('ai_ticket_insights', static function ($table) {
                $table->unsignedInteger('conversation_id')->primary();
                $table->string('revision',64);
                $table->string('state',16);
                $table->string('ticket_version',64);
                $table->dateTime('source_updated_at')->nullable();
                $table->unsignedInteger('message_count')->default(0);
                $table->unsignedTinyInteger('priority')->nullable();
                $table->string('summary',240)->nullable();
                $table->timestamp('updated_at')->nullable();
            });
        }
        if (!Schema::hasTable('ai_analysis_days')) {
            Schema::create('ai_analysis_days', static function ($table) {
                $table->date('day')->primary();
                $table->unsignedInteger('attempts')->default(0);
            });
        }
    }
}
