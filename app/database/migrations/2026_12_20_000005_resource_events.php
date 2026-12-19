<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('resource_events', function (Blueprint $table): void {
            $table->date('day');
            $table->unsignedBigInteger('post_id');
            $table->string('locale', 10);
            $table->unsignedBigInteger('media_id');
            $table->unsignedBigInteger('requests')->default(0);
            $table->primary(['day', 'post_id', 'locale', 'media_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('resource_events');
    }
};
