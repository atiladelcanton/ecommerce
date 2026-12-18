<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('size_guides', function (Blueprint $table): void {
            $table->id();
            $table->string('name')->unique();
            $table->string('basis', 20);
            $table->text('instructions')->nullable();
            $table->decimal('tolerance_cm', 12, 2)->nullable();
            $table->json('rows');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('size_guides');
    }
};
