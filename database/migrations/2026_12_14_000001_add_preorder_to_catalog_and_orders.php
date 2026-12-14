<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table): void {
            $table->dateTime('preorder_starts_at')->nullable();
            $table->dateTime('preorder_ends_at')->nullable();
            $table->date('preorder_dispatch_on')->nullable();
            $table->unsignedInteger('preorder_limit')->nullable();
            $table->boolean('preorder_unlimited')->default(false);
        });
        Schema::table('orders', function (Blueprint $table): void {
            $table->date('preorder_dispatch_on')->nullable()->index();
            $table->unsignedBigInteger('preorder_review_payment_id')->nullable()->index();
            $table->dateTime('preorder_financial_resolved_at')->nullable();
            $table->json('preorder_financial_resolution')->nullable();
        });
        Schema::table('order_items', function (Blueprint $table): void {
            $table->string('availability_snapshot', 16)->nullable();
            $table->date('preorder_dispatch_on')->nullable();
        });
        Schema::table('inventory_reservations', function (Blueprint $table): void {
            $table->index(['product_id', 'pool_type', 'released_at'], 'inventory_preorder_pool_index');
        });
    }

    public function down(): void
    {
        if (Schema::hasIndex('inventory_reservations', 'inventory_preorder_pool_index')) {
            Schema::table('inventory_reservations', fn (Blueprint $table) => $table->dropIndex('inventory_preorder_pool_index'));
        }
        Schema::table('order_items', fn (Blueprint $table) => $table->dropColumn(['availability_snapshot', 'preorder_dispatch_on']));
        Schema::table('orders', function (Blueprint $table): void {
            $table->dropIndex(['preorder_dispatch_on']);
            $table->dropIndex(['preorder_review_payment_id']);
            $table->dropColumn(['preorder_dispatch_on', 'preorder_review_payment_id', 'preorder_financial_resolved_at', 'preorder_financial_resolution']);
        });
        Schema::table('products', fn (Blueprint $table) => $table->dropColumn(['preorder_starts_at', 'preorder_ends_at', 'preorder_dispatch_on', 'preorder_limit', 'preorder_unlimited']));
    }
};
