<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('analytics_campaigns', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 120);
            $table->text('description')->nullable();
            $table->string('identifier', 80)->unique();
            $table->date('starts_at')->nullable();
            $table->date('ends_at')->nullable();
            $table->string('status', 16)->default('active')->index();
            $table->timestamps();
        });

        Schema::create('analytics_campaign_links', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('campaign_id')->constrained('analytics_campaigns')->cascadeOnDelete();
            $table->string('label', 120);
            $table->string('destination_url', 2048);
            $table->char('link_hash', 64);
            $table->string('utm_source', 80);
            $table->string('utm_medium', 80);
            $table->string('utm_content', 80);
            $table->string('status', 16)->default('active')->index();
            $table->timestamps();
            $table->unique(['campaign_id', 'link_hash']);
            $table->index(['campaign_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('analytics_campaign_links');
        Schema::dropIfExists('analytics_campaigns');
    }
};
