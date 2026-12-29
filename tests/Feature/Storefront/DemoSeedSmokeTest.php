<?php

namespace Tests\Feature\Storefront;

use Digbly\Core\Auth\Models\User;
use Digbly\Core\Models\MediaItem;
use Digbly\Core\Models\Menus\Menu;
use Digbly\Core\Models\Pages\Page;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Ecommerce\Models\Product;
use Modules\Ecommerce\Models\Variant;
use Modules\Ecommerce\Support\Currency;
use Tests\TestCase;

class DemoSeedSmokeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->artisan('demo:seed')->assertSuccessful();
    }

    public function test_seeded_storefront_pages_render_in_english_and_vietnamese(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertViewIs('frontend.pages.home')
            ->assertSee('Mornbloom')
            ->assertSee('Simple rituals for happy skin')
            ->assertSeeInOrder(['Free shipping', 'Best picks', 'Our products', 'View more', 'Send'])
            ->assertSee('Calendula facial oil');

        $this->get('/vi')
            ->assertOk()
            ->assertSee('Chăm da thật đơn giản')
            ->assertSee('Sản phẩm nổi bật')
            ->assertSee('href="/vi/about"', false)
            ->assertSee('Dầu dưỡng mặt cúc xu xi');

        $this->assertSame('USD', Currency::base());

        $this->get('/collections/all')->assertOk()->assertViewIs('frontend.pages.catalog')->assertSee('products');
        $this->get('/vi/collections/cham-soc-da-mat')->assertOk()->assertSee('Dầu dưỡng hạt kiwi');
        $this->get('/collections/face-care')->assertOk()->assertSee('Botanical essence duo');
        $this->get('/products/calendula-facial-oil')
            ->assertOk()
            ->assertViewIs('frontend.pages.product')
            ->assertSee('$24.00');
        $this->get('/vi/products/dau-duong-mat-cuc-xu-xi')->assertOk()->assertSee('Quy cách');
        $this->get('/search?q=soap')->assertOk()->assertViewIs('frontend.pages.search')->assertSee('Coffee swirl soap');
        $this->get('/cart')->assertOk()->assertViewIs('frontend.pages.cart');
        $this->get('/categories/journal')->assertOk()->assertViewIs('frontend.pages.category');
        $this->get('/posts/evening-ritual')->assertOk()->assertViewIs('frontend.pages.post');
        $this->get('/about')->assertOk()->assertViewIs('frontend.pages.page');
        $this->get('/vi/gioi-thieu')->assertOk()->assertViewIs('frontend.pages.page');
        $this->get('/does-not-exist')->assertNotFound()->assertSee('Page not found');
    }

    public function test_every_bundled_product_image_exists(): void
    {
        $data = json_decode((string) file_get_contents(database_path('data/beauty-shop/store.json')), true);

        foreach ($data['products'] as $product) {
            foreach ($product['images'] as $image) {
                $this->assertFileExists(database_path('data/beauty-shop/images/'.$image));
            }
        }
    }

    public function test_reseeding_is_idempotent(): void
    {
        $counts = fn (): array => [Product::query()->count(), Variant::query()->count(), MediaItem::query()->count(), Menu::query()->count(), Page::query()->count()];
        $before = $counts();

        $this->artisan('demo:seed')->assertSuccessful();

        $this->assertSame($before, $counts());
    }

    public function test_seeded_menus_resolve_category_urls(): void
    {
        $response = $this->get('/')->assertOk();

        $response->assertViewHas('navMenu', function (array $items): bool {
            return count($items) > 0
                && collect($items)->contains(fn (array $item) => is_string($item['url'] ?? null) && str_contains($item['url'], '/collections/'));
        });
    }

    public function test_customizer_copy_overrides_translated_defaults(): void
    {
        theme_setting()->set('hero_title_1', 'A custom headline');

        $this->get('/')->assertOk()->assertSee('A custom headline')->assertDontSee('Simple rituals for happy skin');
    }

    public function test_admin_customizer_and_menu_builder_expose_storefront_settings(): void
    {
        $admin = User::factory()->create(['is_super_admin' => true]);

        $this->actingAs($admin, 'web')
            ->get('/admin/customize')
            ->assertOk()
            ->assertSee('Footer &amp; contact', false)
            ->assertSee('Homepage slider')
            ->assertSee('Homepage products')
            ->assertSee('Service promises')
            ->assertSee('Store features');

        $this->actingAs($admin, 'web')
            ->get('/admin/menus')
            ->assertOk()
            ->assertSee('Header main menu');

        $this->actingAs($admin, 'web')
            ->get('/admin/ecommerce/settings')
            ->assertOk()
            ->assertSee('ecommerce_base_currency', false);
    }
}
