<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('analytics_visitors', function (Blueprint $table): void {
            $table->id();
            $table->uuid('visitor_uuid')->unique();
            $table->dateTime('first_seen_at', 3);
            $table->dateTime('last_seen_at', 3)->index();
            $table->dateTime('identity_expires_at', 3)->index();
            $table->dateTime('revoked_at', 3)->nullable()->index();
        });

        Schema::create('analytics_sessions', function (Blueprint $table): void {
            $table->id();
            $table->uuid('session_uuid')->unique();
            $table->foreignId('visitor_id')->constrained('analytics_visitors')->cascadeOnDelete();
            $table->dateTime('started_at', 3);
            $table->dateTime('last_activity_at', 3)->index();
            $table->dateTime('last_page_at', 3)->nullable();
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
            $table->index(['visitor_id', 'started_at']);
            $table->index('started_at');
        });

        Schema::create('analytics_events', function (Blueprint $table): void {
            $table->id();
            $table->uuid('event_uuid')->unique();
            $table->foreignId('session_id')->constrained('analytics_sessions')->cascadeOnDelete();
            $table->string('event_name', 32);
            $table->string('page_path', 200);
            foreach (['product', 'variant', 'category', 'order'] as $entity) {
                $table->unsignedBigInteger($entity.'_id')->nullable();
            }
            $table->unsignedInteger('quantity')->nullable();
            $table->unsignedBigInteger('value_cents')->nullable();
            $table->json('properties')->nullable();
            $table->dateTime('occurred_at', 3);
            $table->dateTime('received_at', 3)->index();
            $table->index(['session_id', 'occurred_at']);
            $table->index(['event_name', 'occurred_at']);
            $table->index(['order_id', 'event_name']);
        });

        Schema::create('analytics_order_attributions', function (Blueprint $table): void {
            $table->foreignId('order_id')->primary()->constrained()->cascadeOnDelete();
            $table->foreignId('session_id')->constrained('analytics_sessions')->cascadeOnDelete();
            $table->unsignedInteger('consent_version');
            $table->dateTime('consent_expires_at', 3);
            $table->dateTime('created_at', 3)->index();
            $table->dateTime('purchase_recorded_at', 3)->nullable();
            $table->index(['purchase_recorded_at', 'order_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('analytics_order_attributions');
        Schema::dropIfExists('analytics_events');
        Schema::dropIfExists('analytics_sessions');
        Schema::dropIfExists('analytics_visitors');
    }
};
