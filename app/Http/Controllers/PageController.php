<?php

namespace App\Http\Controllers;

use App\Services\Content\PageContent;
use Illuminate\Contracts\View\View;

class PageController extends Controller
{
    public function contact(PageContent $content): View
    {
        return view('contact', [
            'pageContent' => $content->content('contact'),
        ]);
    }

    public function legal(PageContent $content, string $locale, string $page): View
    {
        abort_unless(in_array($page, ['terms', 'privacy', 'cookies', 'cancellation-refund'], true), 404);

        return view('legal', [
            'page' => $page,
            'pageContent' => $content->content($page),
        ]);
    }
}
