<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Cumulative views or downloads reported by each other platform through the end of a month.
     */
    public function up(): void
    {
        Schema::create('platform_counts', function (Blueprint $table): void {
            $table->id();
            $table->string('platform', 100);
            $table->char('month', 7);
            $table->unsignedBigInteger('events');
            $table->unsignedBigInteger('duplicates')->default(0);
            $table->string('source', 500);
            $table->foreignId('user_id')->constrained();
            $table->timestamps();
            $table->unique(['platform', 'month']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('platform_counts');
    }
};
