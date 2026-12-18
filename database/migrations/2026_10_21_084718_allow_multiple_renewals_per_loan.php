<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('loan_renewals', function (Blueprint $table): void {
            $table->index('loan_id');
        });
        Schema::table('loan_renewals', function (Blueprint $table): void {
            $table->dropUnique(['loan_id']);
        });
    }

    public function down(): void
    {
        if (DB::table('loan_renewals')->select('loan_id')->groupBy('loan_id')->havingRaw('COUNT(*) > 1')->exists()) {
            throw new RuntimeException('Cannot restore the one-renewal constraint while multiple renewal records exist. Preserve the history and use a forward migration.');
        }

        Schema::table('loan_renewals', function (Blueprint $table): void {
            $table->unique('loan_id');
        });
        Schema::table('loan_renewals', function (Blueprint $table): void {
            $table->dropIndex(['loan_id']);
        });
    }
};
