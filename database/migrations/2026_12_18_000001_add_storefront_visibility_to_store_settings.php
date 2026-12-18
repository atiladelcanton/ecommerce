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
            $table->boolean('show_phone')->default(true)->after('seo_description');
            $table->boolean('show_whatsapp')->default(true)->after('show_phone');
            $table->boolean('show_email')->default(true)->after('show_whatsapp');
            $table->boolean('show_address')->default(true)->after('show_email');
            $table->boolean('show_cnpj')->default(true)->after('show_address');
            $table->boolean('show_social_links')->default(true)->after('show_cnpj');
        });
    }

    public function down(): void
    {
        Schema::table('store_settings', function (Blueprint $table): void {
            $table->dropColumn([
                'show_phone',
                'show_whatsapp',
                'show_email',
                'show_address',
                'show_cnpj',
                'show_social_links',
            ]);
        });
    }
};
