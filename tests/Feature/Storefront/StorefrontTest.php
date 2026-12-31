<?php

namespace Tests\Feature\Storefront;

use Digbly\Core\Facades\Setting;
use Digbly\Core\Models\Language;
use Digbly\Core\Models\Pages\Page;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Ecommerce\Models\Cart;
use Modules\Ecommerce\Models\Category;
use Modules\Ecommerce\Models\Coupon;
use Modules\Ecommerce\Models\Order;
use Modules\Ecommerce\Models\PaymentMethod;
use Modules\Ecommerce\Models\Product;
use Modules\Ecommerce\Models\ShippingRate;
use Modules\Ecommerce\Models\ShippingZone;
use Modules\Ecommerce\Models\Variant;
use Tests\TestCase;

class StorefrontTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Setting::set('language', 'en');
        Setting::set('multiple_language', 'none');
    }

    protected function makeProduct(string $slug = 'sony-tv', int $price = 19000, int $compare = 22000, int $stock = 10, array $attributes = []): array
    {
        $product = Product::query()->create(array_merge([
            'status' => Product::STATUS_PUBLISHED,
            'brand' => 'Sony',
            'options' => [],
            'images' => [],
            'rating_avg' => 4.5,
            'rating_count' => 12,
        ], $attributes));

        $product->translations()->create([
            'locale' => 'en',
            'name' => 'Sony Bravia '.$slug,
            'slug' => $slug,
            'description' => 'A great television.',
            'content' => '<p>Rich detail and vivid colour.</p>',
        ]);

        $variant = Variant::query()->create([
            'product_id' => $product->id,
            'sku' => strtoupper($slug).'-1',
            'options' => [],
            'price' => $price,
            'compare_at_price' => $compare ? $compare : null,
            'stock' => $stock,
            'is_active' => true,
            'position' => 0,
        ]);

        return [$product, $variant];
    }

    protected function makeCategory(string $slug = 'tvs', string $name = 'TVs'): Category
    {
        $category = Category::query()->create(['position' => 0]);

        $category->translations()->create([
            'locale' => 'en',
            'name' => $name,
            'slug' => $slug,
            'description' => 'Televisions and sound.',
        ]);

        return $category;
    }

    protected function seedPaymentAndShipping(): array
    {
        $cod = PaymentMethod::query()->create([
            'driver' => 'cod',
            'config' => [],
            'is_active' => true,
            'position' => 0,
        ]);
        $cod->translations()->create(['locale' => 'en', 'name' => 'Cash on delivery']);

        $zone = ShippingZone::query()->create([
            'name' => 'Vietnam',
            'countries' => ['VN'],
            'regions' => null,
            'is_active' => true,
            'position' => 0,
        ]);

        $rate = ShippingRate::query()->create([
            'zone_id' => $zone->id,
            'name' => 'Standard',
            'type' => ShippingRate::TYPE_FLAT,
            'price' => 3000,
            'is_active' => true,
            'position' => 0,
        ]);

        return [$cod, $rate];
    }

    public function test_catalog_lists_published_products_with_filters(): void
    {
        [$product, $variant] = $this->makeProduct('sony-tv', 19000, 22000, 10);
        $category = $this->makeCategory();
        $product->categories()->sync([$category->id]);

        $draft = Product::query()->create([
            'status' => Product::STATUS_DRAFT,
            'options' => [],
            'images' => [],
        ]);
        $draft->translations()->create([
            'locale' => 'en',
            'name' => 'Hidden product',
            'slug' => 'hidden',
        ]);

        $this->get('/collections/all')
            ->assertOk()
            ->assertViewIs('frontend.pages.catalog')
            ->assertSee('Sony Bravia sony-tv')
            ->assertSee('$190.00')
            ->assertDontSee('Hidden product');

        $this->get('/collections/'.$category->translations()->first()->slug)
            ->assertOk()
            ->assertViewIs('frontend.pages.catalog')
            ->assertSee('Sony Bravia sony-tv');

        // The sidebar still lists best sellers, so check the filtered grid itself.
        $this->get('/collections/all?min_price=200')
            ->assertOk()
            ->assertViewHas('products', fn (array $products): bool => $products['data'] === []);
    }

    public function test_product_page_shows_variants_and_allows_review_submission(): void
    {
        [$product, $variant] = $this->makeProduct('sony-tv', 19000, 22000, 10);

        $this->get('/products/sony-tv')
            ->assertOk()
            ->assertViewIs('frontend.pages.product')
            ->assertSee('Sony Bravia sony-tv')
            ->assertSee('Rich detail and vivid colour.', false)
            ->assertSee('Write a review');

        $this->post("/products/{$product->id}/reviews", [
            'rating' => 5,
            'title' => 'Excellent picture',
            'body' => 'Very happy with this TV.',
        ])->assertRedirect();

        $this->assertDatabaseHas('ecommerce_product_reviews', [
            'product_id' => $product->id,
            'rating' => 5,
            'is_approved' => false,
        ]);
    }

    public function test_guest_cart_add_update_apply_coupon_and_remove(): void
    {
        [, $variant] = $this->makeProduct('sony-tv', 19000, 22000, 10);
        Coupon::query()->create([
            'code' => 'SAVE10',
            'type' => Coupon::TYPE_PERCENT,
            'value' => 10,
            'is_active' => true,
        ]);

        $this->post('/cart/items', ['variant_id' => $variant->id, 'quantity' => 2])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->get('/cart')
            ->assertOk()
            ->assertViewIs('frontend.pages.cart')
            ->assertSee('Sony Bravia sony-tv')
            ->assertSee('$380.00');

        $this->patch("/cart/items/{$variant->id}", ['quantity' => 1])->assertRedirect('/cart');
        $this->get('/cart')->assertSee('$190.00');

        $this->post('/cart/coupon', ['coupon_code' => 'SAVE10'])->assertRedirect();
        $this->get('/cart')->assertSee('$19.00');

        $this->delete("/cart/items/{$variant->id}")->assertRedirect('/cart');
        $this->delete('/cart/coupon')->assertRedirect();
        $this->assertSame(0, Cart::query()->first()?->items()->count() ?? 0);
    }

    public function test_guest_can_checkout_with_cash_on_delivery(): void
    {
        [$product, $variant] = $this->makeProduct('sony-tv', 19000, 22000, 5);
        [$method, $rate] = $this->seedPaymentAndShipping();

        $this->post('/cart/items', ['variant_id' => $variant->id, 'quantity' => 1]);

        $this->get('/checkout')
            ->assertOk()
            ->assertViewIs('frontend.pages.checkout')
            ->assertSee('Cash on delivery');

        $response = $this->post('/checkout', [
            'customer_name' => 'Nguyen Van A',
            'customer_email' => 'a@example.com',
            'customer_phone' => '0900000000',
            'customer_address' => '1 Test Street',
            'shipping_country' => 'VN',
            'shipping_rate_id' => $rate->id,
            'payment_method_id' => $method->id,
        ]);

        $order = Order::query()->firstOrFail();
        $response->assertRedirect('/orders/'.$order->number);

        $this->assertSame(Order::query()->count(), 1);
        $this->assertSame('Nguyen Van A', $order->customer_name);
        $this->assertSame(19000 + 3000, (int) $order->total);
        $this->assertSame(4, (int) $variant->fresh()->stock);

        $this->get('/orders/'.$order->number)
            ->assertOk()
            ->assertViewIs('frontend.pages.order-success')
            ->assertSee($order->number)
            ->assertSee('Nguyen Van A');
    }

    public function test_home_blocks_render_dynamic_storefront_content(): void
    {
        [$product] = $this->makeProduct('sony-tv', 19000, 22000, 10);
        $category = $this->makeCategory();
        $product->categories()->sync([$category->id]);

        $page = Page::query()->create(['status' => 'published', 'template' => 'landing']);
        $page->translations()->create(['locale' => 'en', 'title' => 'Home', 'slug' => 'home']);

        foreach ([
            ['hero', []],
            ['policies', []],
            ['hot_products', ['title' => 'Hot right now']],
            ['product_tabs', ['title' => 'Shop the shelves', 'limit' => 4]],
        ] as $order => [$key, $data]) {
            $block = $page->blocks()->create([
                'block' => $key,
                'container' => 'content',
                'display_order' => $order + 1,
                'data' => $data,
            ]);
            $block->translations()->create(['locale' => 'en', 'label' => $data['title'] ?? null]);
        }

        theme_setting()->set('home_page', $page->id);

        $this->get('/')
            ->assertOk()
            ->assertViewIs('frontend.pages.home')
            ->assertSee('Hot right now')
            ->assertSee('Shop the shelves')
            ->assertSee('TVs')
            ->assertSee('Sony Bravia sony-tv');

        theme_setting()->set('quick_view', '0');

        $this->get('/')->assertOk()->assertDontSee('quick-view', false);
    }

    public function test_contact_form_emails_the_store_and_validates_input(): void
    {
        theme_setting()->set('email', 'shop@example.com');

        $this->post('/contact', ['contact_name' => '', 'contact_email' => 'nope', 'contact_message' => ''])
            ->assertSessionHasErrorsIn('contact', ['contact_name', 'contact_email', 'contact_message']);

        $this->post('/contact', ['contact_name' => 'A', 'contact_email' => 'a@example.com', 'contact_message' => 'Hi', 'website' => 'spam'])
            ->assertSessionHasErrorsIn('contact', ['website']);

        $this->post('/contact', ['contact_name' => 'A', 'contact_email' => 'a@example.com', 'contact_message' => 'Hi'])
            ->assertSessionHas('success');

        $sent = app('mailer')->getSymfonyTransport()->messages();
        $this->assertCount(1, $sent);
        $this->assertSame('shop@example.com', $sent[0]->getOriginalMessage()->getTo()[0]->getAddress());

        theme_setting()->set('contact_form', '0');

        $this->post('/contact', [])->assertNotFound();
    }

    public function test_prefix_mode_serves_vietnamese_storefront_routes(): void
    {
        Setting::set('multiple_language', 'prefix');
        Setting::set('language', 'en');

        $product = Product::query()->create([
            'status' => Product::STATUS_PUBLISHED,
            'options' => [],
            'images' => [],
        ]);
        $product->translations()->create(['locale' => 'en', 'name' => 'English TV', 'slug' => 'en-tv']);
        $product->translations()->create(['locale' => 'vi', 'name' => 'Tivi tiếng Việt', 'slug' => 'vi-tv']);
        Variant::query()->create([
            'product_id' => $product->id,
            'sku' => 'VI-TV',
            'options' => [],
            'price' => 100000,
            'stock' => 3,
            'is_active' => true,
        ]);

        $this->get('/vi/collections/all')
            ->assertOk()
            ->assertViewIs('frontend.pages.catalog');

        $this->get('/vi/products/vi-tv')
            ->assertOk()
            ->assertViewIs('frontend.pages.product')
            ->assertSee('Tivi tiếng Việt')
            ->assertSee('1.000,00 $')
            ->assertDontSee('₫');

        $this->get('/vi/products/en-tv')
            ->assertOk()
            ->assertSee('<link rel="canonical" href="'.url('/vi/products/vi-tv').'">', false);
    }

    public function test_prefix_mode_serves_vietnamese_auth_pages_and_localizes_account_links(): void
    {
        Setting::set('multiple_language', 'prefix');
        Setting::set('language', 'en');
        Language::query()->firstOrCreate(['code' => 'en'], ['name' => 'English', 'is_default' => true]);
        Language::query()->firstOrCreate(['code' => 'vi'], ['name' => 'Vietnamese', 'is_default' => false]);

        $this->get('/vi')
            ->assertOk()
            ->assertSee('href="'.url('/vi/login').'"', false);

        $this->get('/vi/login')
            ->assertOk()
            ->assertViewIs('frontend.auth.login')
            ->assertSee('action="'.url('/vi/login').'"', false)
            ->assertSee('href="'.url('/vi/register').'"', false)
            ->assertSee('href="'.url('/vi/forgot-password').'"', false)
            ->assertSee('Mật khẩu');

        $this->get('/vi/register')
            ->assertOk()
            ->assertViewIs('frontend.auth.register')
            ->assertSee('action="'.url('/vi/register').'"', false)
            ->assertSee('Họ và tên')
            ->assertSee('href="'.url('/vi/login').'"', false);

        $this->get('/vi/forgot-password')
            ->assertOk()
            ->assertViewIs('frontend.auth.forgot-password')
            ->assertSee('action="'.url('/vi/forgot-password').'"', false)
            ->assertSee('Đặt lại mật khẩu')
            ->assertSee('href="'.url('/vi/login').'"', false);
    }

    public function test_default_locale_account_link_stays_unprefixed(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('href="'.url('/login').'"', false)
            ->assertDontSee('href="'.url('/vi/login').'"', false);

        $this->get('/login')->assertOk();
    }

    public function test_pages_emit_meta_description_and_canonical_url(): void
    {
        $this->makeProduct('sony-tv', 19000, 22000, 10);

        $this->get('/products/sony-tv')
            ->assertOk()
            ->assertSee('<meta name="description" content="A great television.">', false)
            ->assertSee('<link rel="canonical" href="'.url('/products/sony-tv').'">', false);

        $this->get('/collections/all')
            ->assertOk()
            ->assertSee('<meta name="description"', false)
            ->assertSee('<link rel="canonical" href="'.url('/collections/all').'">', false);
    }

    public function test_empty_search_page_offers_recovery_actions(): void
    {
        $this->makeCategory('tvs', 'TVs');

        $this->get('/search?q=zzzznotfound')
            ->assertOk()
            ->assertViewIs('frontend.pages.search')
            ->assertSee('Nothing matched your search.')
            ->assertSee('Browse all products')
            ->assertSee('Clear search')
            ->assertSee('Popular categories')
            ->assertSee('href="'.url('/collections/all').'"', false)
            ->assertSee('href="'.url('/search').'"', false)
            ->assertSee('href="'.url('/collections/tvs').'"', false);
    }

    public function test_sitemap_index_includes_storefront_providers_and_locale_endpoint(): void
    {
        [$product] = $this->makeProduct('sony-tv', 19000, 22000, 10);
        $category = $this->makeCategory('tvs', 'TVs');
        $product->categories()->sync([$category->id]);

        $this->get('/sitemap.xml')
            ->assertOk()
            ->assertSee('sitemap/products/page-1.xml', false)
            ->assertSee('sitemap/product-categories/page-1.xml', false);

        $this->get('/sitemap/products/page-1.xml')
            ->assertOk()
            ->assertSee(url('/products/sony-tv'), false);

        $this->get('/sitemap/product-categories/page-1.xml')
            ->assertOk()
            ->assertSee(url('/collections/tvs'), false);

        Setting::set('multiple_language', 'prefix');

        $this->get('/vi/sitemap.xml')
            ->assertOk()
            ->assertSee('<sitemapindex', false);

        $this->get('/vi/sitemap/products/page-1.xml')
            ->assertOk()
            ->assertSee(url('/products/sony-tv'), false);
    }
}
