<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('doctor_profiles')) {
            return;
        }

        $columns = ['insurances', 'visibility', 'stats'];
        $rows = DB::table('doctor_profiles')->get(['id', ...$columns]);

        foreach ($rows as $row) {
            $updates = [];

            foreach ($columns as $column) {
                $raw = $row->{$column};
                if (! is_string($raw) || $raw === '') {
                    continue;
                }

                $value = $raw;
                $depth = 0;
                while (is_string($value) && $depth < 4) {
                    $decoded = json_decode($value, true);
                    if (json_last_error() !== JSON_ERROR_NONE) {
                        $value = null;
                        break;
                    }
                    $value = $decoded;
                    $depth++;
                }

                // Only rewrite rows that needed more than one decode and
                // end up as a real array.
                if ($depth > 1 && is_array($value)) {
                    $updates[$column] = json_encode($value, JSON_UNESCAPED_UNICODE);
                }
            }

            if ($updates !== []) {
                DB::table('doctor_profiles')->where('id', $row->id)->update($updates);
            }
        }
    }

    public function down(): void
    {
        // Data repair cannot be reversed.
    }
};
