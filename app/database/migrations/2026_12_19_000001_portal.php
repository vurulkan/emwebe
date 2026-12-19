<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->boolean('admin')->default(false);
            $t->boolean('active')->default(true);
        });
        Schema::create('countries', function (Blueprint $t) {
            $t->id();
            $t->string('code')->unique();
            $t->string('name');
        });
        Schema::create('schools', function (Blueprint $t) {
            $t->id();
            $t->foreignId('country_id')->constrained();
            $t->string('name')->unique();
            $t->string('city');
        });
        Schema::create('memberships', function (Blueprint $t) {
            $t->foreignId('school_id')->constrained();
            $t->foreignId('user_id')->constrained();
            $t->primary(['user_id', 'school_id']);
        });
        Schema::create('media', function (Blueprint $t) {
            $t->id();
            $t->foreignId('school_id')->constrained();
            $t->string('path')->unique();
        });
        Schema::create('posts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained();
            $t->foreignId('school_id')->constrained();
            $t->string('kind');
            $t->string('locale')->default('en');
            $t->string('slug')->unique();
            $t->unsignedBigInteger('live')->nullable();
            $t->unsignedBigInteger('latest')->nullable();
            $t->timestamps();
        });
        Schema::create('revisions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('post_id')->constrained();
            $t->foreignId('user_id')->constrained();
            $t->string('state')->index();
            $t->string('title');
            $t->json('content');
            $t->text('feedback')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['revisions', 'posts', 'media', 'memberships', 'schools', 'countries'] as $name) {
            Schema::dropIfExists($name);
        }Schema::table('users', fn (Blueprint $t) => $t->dropColumn(['active', 'admin']));
    }
};
