<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Legacy compatibility: the initial module backfill predated the SMS
 * category. Reclassify only untouched "general"/NULL workflows that clearly
 * belong to SMS (key prefix, SMS trigger or SEND_SMS action). Explicit user
 * choices are never overwritten.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('workflows') || ! Schema::hasColumn('workflows', 'module')) {
            return;
        }

        $query = DB::table('workflows')
            ->where(function ($q) {
                $q->whereNull('module')->orWhere('module', 'general');
            })
            ->where(function ($q) {
                $q->where('key', 'like', 'sms\_%');

                if (Schema::hasTable('workflow_triggers')) {
                    $q->orWhereExists(function ($sub) {
                        $sub->select(DB::raw(1))
                            ->from('workflow_triggers')
                            ->whereColumn('workflow_triggers.workflow_id', 'workflows.id')
                            ->where('workflow_triggers.type', 'SMS');
                    });
                }

                if (Schema::hasTable('workflow_stages') && Schema::hasTable('workflow_actions')) {
                    $q->orWhereExists(function ($sub) {
                        $sub->select(DB::raw(1))
                            ->from('workflow_actions')
                            ->join('workflow_stages', 'workflow_stages.id', '=', 'workflow_actions.stage_id')
                            ->whereColumn('workflow_stages.workflow_id', 'workflows.id')
                            ->where('workflow_actions.action_type', 'SEND_SMS');
                    });
                }
            });

        $query->update(['module' => 'sms']);
    }

    public function down(): void
    {
        // Non-destructive: reclassification of legacy rows is intentionally
        // not reversed, as the original category cannot be recovered.
    }
};
