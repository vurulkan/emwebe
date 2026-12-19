<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('media', function (Blueprint $t) {
            $t->foreignId('author_id')->nullable()->constrained('users');
            $t->string('kind', 16)->nullable();
            $t->string('name')->nullable();
            $t->string('mime')->nullable();
            $t->unsignedBigInteger('bytes')->default(0);
            $t->string('thumb')->nullable();
            $t->string('youtube', 11)->nullable();
            $t->string('description', 500)->nullable();
            $t->text('transcript')->nullable();
            $t->string('permission')->nullable();
            $t->date('expires')->nullable();
            $t->timestamp('revoked_at')->nullable();
            $t->foreignId('revoked_by')->nullable()->constrained('users');
            $t->timestamp('created_at')->nullable();
            $t->index(['school_id', 'kind', 'id']);
        });
        Schema::create('revision_media', function (Blueprint $t) {
            $t->foreignId('revision_id')->constrained()->cascadeOnDelete();
            $t->foreignId('media_id')->constrained('media');
            $t->primary(['revision_id', 'media_id']);
            $t->index(['media_id', 'revision_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('revision_media');
        Schema::table('media', function (Blueprint $t) {
            $t->dropConstrainedForeignId('author_id');
            $t->dropConstrainedForeignId('revoked_by');
            $t->dropIndex(['school_id', 'kind', 'id']);
            $t->dropColumn(['kind', 'name', 'mime', 'bytes', 'thumb', 'youtube', 'description', 'transcript', 'permission', 'expires', 'revoked_at', 'created_at']);
        });
    }
};
