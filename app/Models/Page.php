<?php

namespace App\Models;

use App\Services\Content\PageContent;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Page extends Model
{
    protected $table = 'page';

    protected $fillable = [
        'slug',
        'estado_codigo',
        'is_legal',
        'updated_by',
    ];

    protected function casts(): array
    {
        return ['is_legal' => 'boolean'];
    }

    protected static function booted(): void
    {
        static::saved(fn (Page $page) => PageContent::forget($page->slug));

        static::deleted(fn (Page $page) => PageContent::forget($page->slug));

        static::saving(function (Page $page): void {
            $user = auth()->user();

            if (! $user || $user->isAdmin() || ! $page->exists) {
                return;
            }

            if ($page->getOriginal('estado_codigo') === 'publicado' || $page->isDirty('estado_codigo')) {
                throw new AuthorizationException(__('admin.forbidden'));
            }
        });
    }

    public function estado(): BelongsTo
    {
        return $this->belongsTo(EstadoPagina::class, 'estado_codigo', 'codigo');
    }

    public function translations(): HasMany
    {
        return $this->hasMany(PageTraduccion::class);
    }

    public function translation(string $lang): ?PageTraduccion
    {
        return $this->translations->firstWhere('idioma_codigo', $lang);
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
