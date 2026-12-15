<?php

namespace App\Providers;

use App\Models\ContactMessage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Force HTTPS in production (Heroku uses a reverse proxy)
        if (config('app.env') === 'production') {
            URL::forceScheme('https');
        }

        // Set Spanish locale for Carbon
        setlocale(LC_TIME, 'es_ES.UTF-8', 'es_ES', 'Spanish');

        // Unread contact messages badge in the admin sidebar
        View::composer('layouts.partials.admin-sidebar', function ($view) {
            $view->with('unreadMessages', ContactMessage::unread()->count());
        });
    }
}
