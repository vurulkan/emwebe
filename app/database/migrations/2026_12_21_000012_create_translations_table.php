<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Interface texts the institution reviewed or suggested; they override the shipped lang/{code}.json drafts.
     * A site translator's account lists the languages they may edit.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('translates', 40)->nullable()->after('admin');
        });
        Schema::create('translations', function (Blueprint $table) {
            $table->id();
            $table->string('locale', 5);
            $table->char('key_hash', 40);
            $table->text('key');
            $table->text('value');
            $table->boolean('pending')->default(false);
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
            $table->unique(['locale', 'key_hash', 'pending']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('translations');
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('translates');
        });
    }
};
