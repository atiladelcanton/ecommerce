<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table): void {
            $table->string('provider_payment_id', 100)->nullable()->after('external_id');
            $table->index(
                ['gateway', 'environment', 'provider_payment_id'],
                'payments_provider_payment_index',
            );
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table): void {
            $table->dropIndex('payments_provider_payment_index');
            $table->dropColumn('provider_payment_id');
        });
    }
};
