<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('launch_interests', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->string('name')->nullable();
            $email = $table->string('email', 254);
            if (Schema::getConnection()->getDriverName() === 'mysql') {
                $email->collation('utf8mb4_bin');
            }
            $table->string('notice_version', 64);
            $table->string('consent_text');
            $table->string('status', 16)->default('pending');
            $table->unsignedInteger('attempts')->default(0);
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();
            $table->unique(['product_id', 'email']);
            $table->index(['product_id', 'status', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('launch_interests');
    }
};
