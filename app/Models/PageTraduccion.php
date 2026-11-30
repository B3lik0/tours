<?php

namespace App\Models;

use App\Services\Content\PageContent;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PageTraduccion extends Model
{
    protected $table = 'page_traduccion';

    protected $fillable = ['page_id', 'idioma_codigo', 'title', 'body'];

    protected static function booted(): void
    {
        static::saved(function (PageTraduccion $translation): void {
            if ($translation->page !== null) {
                PageContent::forget($translation->page->slug);
            }
        });

        static::deleted(function (PageTraduccion $translation): void {
            if ($translation->page !== null) {
                PageContent::forget($translation->page->slug);
            }
        });
    }

    public function page(): BelongsTo
    {
        return $this->belongsTo(Page::class);
    }

    public function idioma(): BelongsTo
    {
        return $this->belongsTo(Idioma::class, 'idioma_codigo', 'codigo');
    }
}
