<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['store_settings', 'products', 'orders', 'order_items'] as $name) {
            Schema::table($name, function (Blueprint $table): void {
                $table->unsignedSmallInteger('preparation_days')->nullable();
            });
        }
    }

    public function down(): void
    {
        foreach (['store_settings', 'products', 'orders', 'order_items'] as $name) {
            Schema::table($name, function (Blueprint $table): void {
                $table->dropColumn('preparation_days');
            });
        }
    }
};
