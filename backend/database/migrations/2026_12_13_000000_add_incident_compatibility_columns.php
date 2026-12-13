<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('incidents')) {
            return;
        }

        $columns = [
            'category' => fn (Blueprint $table) => $table->string('category')->nullable(),
            'barangay' => fn (Blueprint $table) => $table->string('barangay')->nullable(),
            'severity' => fn (Blueprint $table) => $table->string('severity', 20)->nullable(),
            'status' => fn (Blueprint $table) => $table->string('status')->default('Reported'),
        ];

        foreach ($columns as $column => $definition) {
            if (Schema::hasColumn('incidents', $column)) {
                continue;
            }

            Schema::table('incidents', function (Blueprint $table) use ($definition): void {
                $definition($table);
            });
        }
    }

    public function down(): void
    {
        // Compatibility columns are retained so existing incident data remains readable.
    }
};
