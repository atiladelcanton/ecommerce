<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('store_settings', function (Blueprint $table): void {
            $table->json('analytics_options')->nullable();
        });
        Schema::table('analytics_daily_sessions', function (Blueprint $table): void {
            $table->index('session_id');
        });
        Schema::table('analytics_daily_events', function (Blueprint $table): void {
            $table->unsignedInteger('result_count')->nullable();
            $table->unsignedInteger('engagement_ms')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('analytics_daily_events', fn (Blueprint $table) => $table->dropColumn(['result_count', 'engagement_ms']));
        Schema::table('analytics_daily_sessions', fn (Blueprint $table) => $table->dropIndex(['session_id']));
        Schema::table('store_settings', fn (Blueprint $table) => $table->dropColumn('analytics_options'));
    }
};
