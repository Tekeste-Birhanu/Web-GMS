<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class LocaleController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        $supportedLocales = config('app.supported_locales', ['en', 'am']);

        $validated = $request->validate([
            'locale' => ['required', 'string', Rule::in($supportedLocales)],
        ]);

        $locale = $validated['locale'];

        app()->setLocale($locale);
        $request->session()->put('locale', $locale);

        if ($request->user() && $request->user()->locale !== $locale) {
            $request->user()->update([
                'locale' => $locale,
            ]);
        }

        return back();
    }
}
