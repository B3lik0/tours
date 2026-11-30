<?php

namespace App\Services\Seo;

use App\Models\Tour;
use Illuminate\Support\Str;

final class SeoMeta
{
    /**
     * Social preview image for the current page. Only tour pages have one.
     */
    public static function image(): ?string
    {
        $route = request()->route();

        if ($route?->getName() !== 'tour') {
            return null;
        }

        $slug = $route->parameter('slug');

        if (! is_string($slug)) {
            return null;
        }

        $url = Tour::query()
            ->where('slug', $slug)
            ->with('media')
            ->first()
            ?->media
            ->sortBy('position')
            ->first()
            ?->url;

        return is_string($url) && $url !== '' ? self::absoluteUrl($url) : null;
    }

    public static function absoluteUrl(string $url): string
    {
        return Str::startsWith($url, ['http://', 'https://']) ? $url : url($url);
    }
}
