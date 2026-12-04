<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Repair for databases whose `volunteer_documents` table was created by an
 * older migration (with `uploaded_at` / `verified_at`). The current create
 * migration skips an existing table, so those databases never received the
 * review columns that document review and the Admin user pages query.
 * Fresh databases already have every column, so each step is guarded.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('volunteer_documents')) {
            return;
        }

        Schema::table('volunteer_documents', function (Blueprint $table): void {
            if (! Schema::hasColumn('volunteer_documents', 'mime_type')) {
                $table->string('mime_type')->nullable();
            }
            if (! Schema::hasColumn('volunteer_documents', 'review_status')) {
                $table->string('review_status')->default('pending');
            }
            if (! Schema::hasColumn('volunteer_documents', 'reviewed_by')) {
                $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            }
            if (! Schema::hasColumn('volunteer_documents', 'reviewed_at')) {
                $table->timestamp('reviewed_at')->nullable();
            }
        });

        // Documents the old layout marked verified keep that state as approved.
        if (Schema::hasColumn('volunteer_documents', 'verified_at')) {
            DB::table('volunteer_documents')
                ->whereNotNull('verified_at')
                ->whereNull('reviewed_at')
                ->update([
                    'review_status' => 'approved',
                    'reviewed_at' => DB::raw('verified_at'),
                ]);
        }
    }

    public function down(): void
    {
        // Intentionally empty: on fresh databases these columns belong to the
        // create migration, so dropping them here would break its schema.
    }
};
