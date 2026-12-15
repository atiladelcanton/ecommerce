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
            $table->boolean('analytics_enabled')->default(true)->after('cookie_consent_version');
            $table->boolean('analytics_exclude_admins')->default(true)->after('analytics_enabled');
            $table->boolean('analytics_exclude_bots')->default(true)->after('analytics_exclude_admins');
            $table->unsignedSmallInteger('analytics_retention_days')->default(90)->after('analytics_exclude_bots');
            $table->unsignedSmallInteger('analytics_consolidated_retention_months')->default(24)->after('analytics_retention_days');
        });
    }

    public function down(): void
    {
        Schema::table('store_settings', function (Blueprint $table): void {
            $table->dropColumn([
                'analytics_enabled',
                'analytics_exclude_admins',
                'analytics_exclude_bots',
                'analytics_retention_days',
                'analytics_consolidated_retention_months',
            ]);
        });
    }
};
