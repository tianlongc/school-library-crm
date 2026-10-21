<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cms_pages', function (Blueprint $table): void {
            $table->unsignedInteger('version')->default(0);
        });

        Schema::create('cms_page_revisions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('cms_page_id')
                ->constrained('cms_pages')->cascadeOnDelete();
            $table->unsignedInteger('version');
            $table->string('kind', 20);
            $table->json('content');
            $table->foreignId('created_by_user_id')
                ->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['cms_page_id', 'id']);
        });

        Schema::table('community_post_comments', function (Blueprint $table): void {
            $table->timestamp('hidden_at')->nullable();
        });

        Schema::create('community_reports', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('community_post_id')
                ->constrained('community_posts')->restrictOnDelete();
            $table->foreignId('community_post_comment_id')
                ->nullable()->constrained('community_post_comments')->restrictOnDelete();
            $table->foreignId('reporter_user_id')
                ->nullable()->constrained('users')->nullOnDelete();
            $table->string('target_key', 80);
            $table->text('reason');
            $table->string('status', 20)->default('open');
            $table->string('decision', 20)->nullable();
            $table->text('note')->nullable();
            $table->foreignId('reviewed_by_user_id')
                ->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            $table->unique(['reporter_user_id', 'target_key']);
            $table->index(['status', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('community_reports');

        Schema::table('community_post_comments', function (Blueprint $table): void {
            $table->dropColumn('hidden_at');
        });

        Schema::dropIfExists('cms_page_revisions');

        Schema::table('cms_pages', function (Blueprint $table): void {
            $table->dropColumn('version');
        });
    }
};
