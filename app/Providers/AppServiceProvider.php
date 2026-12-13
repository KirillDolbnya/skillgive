<?php

namespace App\Providers;

use App\Telegram\Keyboards\OpenAppKeyboard;
use App\Telegram\Keyboards\SetChatMenuButton;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(OpenAppKeyboard::class, function (): OpenAppKeyboard {
            $url = config('services.telegram.webapp_url');

            return new OpenAppKeyboard($url);
        });

        $this->app->bind(SetChatMenuButton::class, function (): SetChatMenuButton {
            $url = config('services.telegram.webapp_url');

            return new SetChatMenuButton($url);
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
