<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('analytics_daily_sessions', function (Blueprint $table): void {
            $table->id();
            $table->date('date')->index();
            $table->unsignedBigInteger('session_id');
            $table->unsignedBigInteger('visitor_id');
            $table->dateTime('started_at', 3);
            $table->string('landing_page', 200);
            $table->string('exit_page', 200);
            $table->string('referrer_domain', 253)->nullable();
            $table->string('traffic_source', 24)->default('direct_unknown');
            foreach (['source', 'medium', 'campaign', 'content', 'term'] as $part) {
                $table->string('utm_'.$part, 80)->nullable();
            }
            $table->char('country_code', 2)->nullable();
            $table->string('region_code', 12)->nullable();
            $table->string('region_name', 80)->nullable();
            $table->string('city', 80)->nullable();
            $table->string('device_type', 12)->nullable();
            $table->string('browser', 20)->nullable();
            $table->string('operating_system', 20)->nullable();
            $table->unsignedInteger('page_views_count')->default(0);
            $table->unsignedBigInteger('engagement_ms')->default(0);
            $table->boolean('is_bounce')->default(true);
            $table->boolean('is_engaged')->default(false);
            $table->dateTime('consolidated_at', 3);
            $table->unique(['date', 'session_id']);
            $table->index(['date', 'traffic_source']);
            $table->index(['date', 'device_type']);
            $table->index(['date', 'country_code']);
            $table->index(['date', 'landing_page']);
            $table->index(['date', 'is_engaged']);
            $table->index(['visitor_id', 'date']);
        });

        Schema::create('analytics_daily_events', function (Blueprint $table): void {
            $table->id();
            $table->date('date')->index();
            $table->uuid('event_uuid')->unique();
            $table->unsignedBigInteger('session_id');
            $table->unsignedBigInteger('visitor_id');
            $table->string('event_name', 32);
            $table->string('page_path', 200);
            $table->unsignedBigInteger('product_id')->nullable();
            $table->unsignedBigInteger('variant_id')->nullable();
            $table->unsignedBigInteger('category_id')->nullable();
            $table->unsignedBigInteger('order_id')->nullable();
            $table->unsignedInteger('quantity')->nullable();
            $table->unsignedBigInteger('value_cents')->nullable();
            $table->string('search_term', 80)->nullable();
            $table->dateTime('occurred_at', 3);
            $table->dateTime('consolidated_at', 3);
            $table->index(['date', 'event_name']);
            $table->index(['date', 'product_id']);
            $table->index(['date', 'category_id']);
            $table->index(['date', 'page_path']);
            $table->index(['date', 'search_term']);
            $table->index(['session_id', 'date']);
            $table->index(['visitor_id', 'date']);
            $table->index(['order_id', 'event_name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('analytics_daily_events');
        Schema::dropIfExists('analytics_daily_sessions');
    }
};
