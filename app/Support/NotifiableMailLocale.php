<?php

namespace App\Support;

use App\Models\User;

final class NotifiableMailLocale
{
    /**
     * @template T
     *
     * @param  callable(): T  $callback
     * @return T
     */
    public static function using(object $notifiable, callable $callback): mixed
    {
        $locale = self::resolve($notifiable);
        $previous = app()->getLocale();

        try {
            app()->setLocale($locale);

            return $callback();
        } finally {
            app()->setLocale($previous);
        }
    }

    public static function resolve(object $notifiable): string
    {
        if ($notifiable instanceof User) {
            return $notifiable->preferredEmailLocale();
        }

        return config('app.locale', 'en');
    }
}
