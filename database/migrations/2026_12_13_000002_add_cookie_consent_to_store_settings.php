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
            $table->string('cookie_notice_title')->nullable()->after('blog_show_on_home');
            $table->text('cookie_notice_message')->nullable()->after('cookie_notice_title');
            $table->text('cookie_notice_categories')->nullable()->after('cookie_notice_message');
            $table->unsignedInteger('cookie_consent_version')->default(1)->after('cookie_notice_categories');
        });
    }

    public function down(): void
    {
        Schema::table('store_settings', function (Blueprint $table): void {
            $table->dropColumn([
                'cookie_notice_title',
                'cookie_notice_message',
                'cookie_notice_categories',
                'cookie_consent_version',
            ]);
        });
    }
};
