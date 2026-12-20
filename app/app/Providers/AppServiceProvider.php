<?php

namespace App\Providers;

use App\DictionaryLoader;
use App\Settings;
use Illuminate\Contracts\Translation\Loader;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->extend('translation.loader', fn (Loader $files) => new DictionaryLoader($files));
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Settings::applyMail();
    }
}
