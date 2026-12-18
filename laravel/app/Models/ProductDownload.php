<?php

namespace App\Models;

use Database\Factories\ProductDownloadFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductDownload extends Model
{
    /** @use HasFactory<ProductDownloadFactory> */
    use HasFactory;

    public const PLATFORMS = ['windows', 'android', 'linux', 'macos'];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'product_id',
        'platform',
        'version',
        'original_name',
        'path',
        'size',
        'downloads_count',
    ];

    /**
     * The attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'size' => 'integer',
            'downloads_count' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * Human readable file size, e.g. "58,4 MB" (pt-BR decimal separator).
     *
     * @return Attribute<string, never>
     */
    protected function sizeHuman(): Attribute
    {
        return Attribute::get(function () {
            $bytes = (int) $this->size;

            if ($bytes < 1048576) {
                return number_format($bytes / 1024, 1, ',', '.').' KB';
            }

            return number_format($bytes / 1048576, 1, ',', '.').' MB';
        });
    }
}
