<?php

namespace App\Models;

use App\Support\HtmlSanitizer;
use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory;

    public const STATUS_PUBLISHED = 'published';

    public const STATUS_SOON = 'soon';

    public const STATUS_DRAFT = 'draft';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'slug',
        'name',
        'tagline',
        'description',
        'color',
        'status',
        'sort_order',
    ];

    /**
     * The attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
        ];
    }

    /**
     * Use the slug in route model binding.
     */
    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /**
     * @return HasMany<ProductScreenshot, $this>
     */
    public function screenshots(): HasMany
    {
        return $this->hasMany(ProductScreenshot::class)->orderBy('sort_order');
    }

    /**
     * @return HasMany<ProductDownload, $this>
     */
    public function downloads(): HasMany
    {
        return $this->hasMany(ProductDownload::class);
    }

    /**
     * Only products that are published on the site.
     *
     * @param  Builder<Product>  $query
     * @return Builder<Product>
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_PUBLISHED);
    }

    /**
     * Guarda a descrição sanitizada: HTML permitido, ou texto puro quando não há tags.
     */
    public function setDescriptionAttribute(?string $value): void
    {
        if ($value === null) {
            $this->attributes['description'] = null;

            return;
        }

        $clean = HtmlSanitizer::clean($value);

        // Texto sem tags fica sem entidades, para o caminho de texto legado em description_html.
        if (! self::containsHtml($clean)) {
            $clean = html_entity_decode($clean, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        }

        $this->attributes['description'] = $clean;
    }

    /**
     * HTML seguro para exibir a descrição na página pública.
     */
    public function getDescriptionHtmlAttribute(): string
    {
        $value = (string) $this->description;

        if (trim($value) === '') {
            return '';
        }

        // Texto legado (sem tags): parágrafos por linha em branco, quebras de linha em <br>.
        if (! self::containsHtml($value)) {
            return collect(preg_split('/\R\s*\R/', trim($value)) ?: [])
                ->filter(fn (string $paragraph): bool => trim($paragraph) !== '')
                ->map(fn (string $paragraph): string => '<p>'.nl2br(e($paragraph)).'</p>')
                ->implode("\n");
        }

        return HtmlSanitizer::clean($value);
    }

    private static function containsHtml(string $value): bool
    {
        return preg_match('/<\/?[a-z][^>]*>/i', $value) === 1;
    }
}
