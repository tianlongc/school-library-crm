<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('circulation_settings', function (Blueprint $table): void {
            $table->id();
            $table->string('key')->unique();
            $table->unsignedSmallInteger('loan_period_days')->default(14);
            $table->unsignedSmallInteger('renewal_period_days')->default(14);
            $table->unsignedSmallInteger('max_renewals')->default(1);
            $table->unsignedSmallInteger('max_outstanding_loans')->nullable()->default(3);
            $table->unsignedInteger('version')->default(0);
            $table->timestamps();
        });

        Schema::create('circulation_setting_changes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('circulation_setting_id')->constrained()->restrictOnDelete();
            $table->json('old_values');
            $table->json('new_values');
            $table->unsignedInteger('version');
            $table->foreignId('changed_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['circulation_setting_id', 'version'], 'circulation_changes_setting_version_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('circulation_setting_changes');
        Schema::dropIfExists('circulation_settings');
    }
};
