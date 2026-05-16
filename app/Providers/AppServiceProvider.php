<?php

namespace App\Providers;

use App\Support\StrongPassword;
use App\Support\WebsiteContent;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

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
        Password::defaults(fn () => StrongPassword::rule());

        if (str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }

        View::composer('*', function (\Illuminate\View\View $view): void {
            $view->with('brandName', WebsiteContent::brandName());
        });
    }
}
