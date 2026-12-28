<?php
/** Install the existing editor tables only during explicit installation. */
namespace Modules\HexawebAIAssist\Database\Migrations;

use Illuminate\Support\Facades\Schema;

/** Install the existing editor tables only during explicit installation. */
final class EditorTables
{
    /** Retain the existing data and supply built-ins only for a fresh catalog. */
    public function install(): void
    {
        if (!Schema::hasTable('ai_assist_templates')) {
            Schema::create('ai_assist_templates', function ($table) {
                $table->increments('id');
                $table->string('provider', 20)->default('any');
                $table->string('name', 255);
                $table->string('description', 500)->nullable();
                $table->text('prompt');
                $table->tinyInteger('is_builtin')->default(0);
                $table->integer('sort_order')->default(0);
                $table->unsignedInteger('created_by')->nullable();
                $table->timestamp('created_at')->nullable();
                $table->timestamp('updated_at')->nullable();
            });
        }
        // Seed built-in templates if none exist with provider='any'
        $anyCount = \DB::table('ai_assist_templates')
            ->where('provider', 'any')
            ->where('is_builtin', 1)
            ->count();

        if ($anyCount === 0) {
            $now = now();
            \DB::table('ai_assist_templates')->insert([
                ['provider' => 'any', 'name' => 'Professional Follow-Up',    'description' => 'A concise, friendly follow-up addressing the customer concern.',        'prompt' => 'Write a professional follow-up email response to the customer. Be concise, friendly, and helpful. Address their concern directly.',                                    'is_builtin' => 1, 'sort_order' => 1, 'created_by' => null, 'created_at' => $now, 'updated_at' => $now],
                ['provider' => 'any', 'name' => 'Apology & Resolution',      'description' => 'Sincere apology with clear resolution or next steps.',                   'prompt' => 'Write a sincere apology email to the customer acknowledging their issue and providing a clear resolution or next steps.',                                         'is_builtin' => 1, 'sort_order' => 2, 'created_by' => null, 'created_at' => $now, 'updated_at' => $now],
                ['provider' => 'any', 'name' => 'Request More Information',  'description' => 'Politely ask for details needed to resolve the issue.',                   'prompt' => 'Write a polite email asking the customer for more information needed to resolve their issue. Be specific about what is needed.',                                 'is_builtin' => 1, 'sort_order' => 3, 'created_by' => null, 'created_at' => $now, 'updated_at' => $now],
                ['provider' => 'any', 'name' => 'Closing / Thank You',       'description' => 'Professional closing confirming issue has been resolved.',                'prompt' => 'Write a professional closing email thanking the customer for their patience and confirming their issue has been resolved.',                                        'is_builtin' => 1, 'sort_order' => 4, 'created_by' => null, 'created_at' => $now, 'updated_at' => $now],
                ['provider' => 'any', 'name' => 'Escalation Notice',         'description' => 'Inform customer of escalation with response time expectations.',          'prompt' => 'Write an email informing the customer their issue is being escalated to a specialist. Set expectations for response time.',                                       'is_builtin' => 1, 'sort_order' => 5, 'created_by' => null, 'created_at' => $now, 'updated_at' => $now],
            ]);
        }
        if (!Schema::hasTable('ai_request_logs')) {
            Schema::create('ai_request_logs', function ($table) {
                $table->increments('id');
                $table->unsignedInteger('user_id')->nullable();
                $table->string('user_email', 255)->nullable();
                $table->string('provider', 20)->nullable();
                $table->string('model', 100)->nullable();
                $table->string('action', 50)->nullable();
                $table->unsignedInteger('conversation_id')->nullable();
                $table->string('page_url', 1000)->nullable();
                $table->string('client_ip', 45)->nullable();
                $table->string('api_url', 255)->nullable();
                $table->longText('request_json')->nullable();
                $table->longText('response_json')->nullable();
                $table->string('status', 20)->nullable();
                $table->text('error_message')->nullable();
                $table->unsignedInteger('duration_ms')->nullable();
                $table->unsignedInteger('input_tokens')->default(0);
                $table->unsignedInteger('output_tokens')->default(0);
                $table->decimal('cost_usd', 10, 6)->default(0);
                $table->timestamp('created_at')->nullable();
            });
        } else {
            // Add cost columns to existing table if missing
            if (!Schema::hasColumn('ai_request_logs', 'input_tokens')) {
                Schema::table('ai_request_logs', function ($table) {
                    $table->unsignedInteger('input_tokens')->default(0)->after('duration_ms');
                    $table->unsignedInteger('output_tokens')->default(0)->after('input_tokens');
                    $table->decimal('cost_usd', 10, 6)->default(0)->after('output_tokens');
                });
            }
        }

        // Add scope column to templates if missing
        if (Schema::hasTable('ai_assist_templates') && !Schema::hasColumn('ai_assist_templates', 'scope')) {
            Schema::table('ai_assist_templates', function ($table) {
                $table->string('scope', 20)->default('all')->after('provider');
            });
        }
        // Add instructions column to templates if missing
        if (Schema::hasTable('ai_assist_templates') && !Schema::hasColumn('ai_assist_templates', 'instructions')) {
            Schema::table('ai_assist_templates', function ($table) {
                $table->text('instructions')->nullable()->after('prompt');
            });
        }
        // Add subject_template column to templates if missing
        if (Schema::hasTable('ai_assist_templates') && !Schema::hasColumn('ai_assist_templates', 'subject_template')) {
            Schema::table('ai_assist_templates', function ($table) {
                $table->string('subject_template', 500)->nullable()->after('instructions');
            });
        }
    }
}
