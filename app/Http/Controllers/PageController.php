<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;

class PageController extends Controller
{
    public function contact(): View
    {
        return view('contact', [
            'contact' => config('site.contact'),
        ]);
    }

    public function legal(string $locale, string $page): View
    {
        abort_unless(in_array($page, ['terms', 'privacy', 'cookies'], true), 404);

        return view('legal', ['page' => $page]);
    }
}
