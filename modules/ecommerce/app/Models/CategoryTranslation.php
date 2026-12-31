<?php

namespace Modules\Ecommerce\Models;

use Digbly\Core\Contracts\Sitemapable;
use Digbly\Core\Traits\HasSitemap;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class CategoryTranslation extends Model implements Sitemapable
{
    use HasSitemap;

    protected $table = 'ecommerce_category_translations';

    protected $fillable = ['category_id', 'locale', 'name', 'slug', 'description'];

    /**
     * Expose categories that currently have at least one published product.
     */
    public function scopeForSitemap(Builder $builder): Builder
    {
        return $builder
            ->join('ecommerce_categories', 'ecommerce_categories.id', '=', 'ecommerce_category_translations.category_id')
            ->select(['ecommerce_category_translations.*'])
            ->whereExists(function ($query): void {
                $query->selectRaw('1')
                    ->from('ecommerce_category_product')
                    ->join('ecommerce_products', 'ecommerce_products.id', '=', 'ecommerce_category_product.product_id')
                    ->whereColumn('ecommerce_category_product.category_id', 'ecommerce_category_translations.category_id')
                    ->where('ecommerce_products.status', Product::STATUS_PUBLISHED)
                    ->where(function ($inner): void {
                        $inner->whereNull('ecommerce_products.publish_at')
                            ->orWhere('ecommerce_products.publish_at', '<=', now());
                    });
            })
            ->orderBy('ecommerce_category_translations.updated_at', 'desc');
    }

    public function getUrl(): string
    {
        return home_url("collections/{$this->slug}", $this->locale);
    }
}
