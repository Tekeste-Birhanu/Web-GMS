<?php

namespace App\Http\Controllers;

use App\Support\WebsiteContent;
use Illuminate\View\View;

class LegalPageController extends Controller
{
    public function terms(): View
    {
        return $this->render('terms');
    }

    public function privacy(): View
    {
        return $this->render('privacy');
    }

    public function support(): View
    {
        $website = WebsiteContent::get();

        return view('legal.show', [
            'page' => 'support',
            'brandName' => WebsiteContent::brandName(),
            'contactCards' => data_get($website, 'contact.cards', []),
            'contactHeading' => data_get($website, 'contact.heading'),
            'contactIntro' => data_get($website, 'contact.intro'),
            'footerLocation' => data_get($website, 'footer.location'),
        ]);
    }

    private function render(string $page): View
    {
        $website = WebsiteContent::get();

        return view('legal.show', [
            'page' => $page,
            'brandName' => WebsiteContent::brandName(),
            'contactCards' => [],
            'contactHeading' => null,
            'contactIntro' => null,
            'footerLocation' => data_get($website, 'footer.location'),
        ]);
    }
}
