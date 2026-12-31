<?php

namespace Modules\Ecommerce\Models;

use Digbly\Core\Contracts\Sitemapable;
use Digbly\Core\Traits\HasSitemap;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class ProductTranslation extends Model implements Sitemapable
{
    use HasSitemap;

    protected $table = 'ecommerce_product_translations';

    protected $fillable = [
        'product_id', 'locale', 'name', 'slug', 'description', 'content', 'meta_title', 'meta_description',
    ];

    public function scopeForSitemap(Builder $builder): Builder
    {
        return $builder
            ->join('ecommerce_products', 'ecommerce_products.id', '=', 'ecommerce_product_translations.product_id')
            ->select(['ecommerce_product_translations.*'])
            ->where('ecommerce_products.status', Product::STATUS_PUBLISHED)
            ->where(function (Builder $query): void {
                $query->whereNull('ecommerce_products.publish_at')
                    ->orWhere('ecommerce_products.publish_at', '<=', now());
            })
            ->orderBy('ecommerce_product_translations.updated_at', 'desc');
    }

    public function getUrl(): string
    {
        return home_url("products/{$this->slug}", $this->locale);
    }
}
