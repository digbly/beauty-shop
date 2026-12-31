<?php

namespace App\Providers;

use App\Support\BrandData;
use App\Support\CartManager;
use App\Support\CategoryPresenter;
use App\Support\MenuSources\CategoryMenuSource;
use App\Support\MenuSources\ProductMenuSource;
use App\Support\NavigationData;
use App\Support\PostPresenter;
use App\Support\ProductPresenter;
use App\Support\SidebarData;
use App\Support\StoreContent;
use Closure;
use Digbly\Core\Blog\Models\Post;
use Digbly\Core\Facades\Customize;
use Digbly\Core\Facades\MenuBox;
use Digbly\Core\Facades\NavMenu;
use Digbly\Core\Facades\PageBlock;
use Digbly\Core\Facades\PageTemplate;
use Digbly\Core\Facades\Sidebar;
use Digbly\Core\Facades\Sitemap;
use Digbly\Core\Facades\ThemeSetting;
use Digbly\Core\Facades\Widget;
use Digbly\Core\Models\Pages\PageBlock as PageBlockModel;
use Digbly\Core\Models\ThemeSidebar;
use Digbly\Core\Support\Customizes\Customize as CustomizeBuilder;
use Digbly\Core\Support\Customizes\CustomizeControl;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\ServiceProvider;
use Modules\Ecommerce\Models\Category;
use Modules\Ecommerce\Models\CategoryTranslation;
use Modules\Ecommerce\Models\PaymentMethod;
use Modules\Ecommerce\Models\Product;
use Modules\Ecommerce\Models\ProductTranslation;

class FrontendServiceProvider extends ServiceProvider
{
    /** Defaults for non-translatable theme settings. */
    protected const SETTING_DEFAULTS = [
        'hotline' => '1900 0000',
        'email' => 'hello@example.com',
        'hero_cta_url' => '/collections/all',
        'hot_limit' => '8',
        'catalog_limit' => '10',
        'quick_view' => '1',
        'floating_cart' => '1',
        'contact_form' => '1',
    ];

    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        $this->registerSidebars();
        $this->registerWidgets();
        $this->registerNavLocations();
        $this->registerMenuBoxes();
        $this->registerPageTemplates();
        $this->registerPageBlocks();
        $this->registerThemeSettings();
        $this->registerCustomizePanels();
        $this->registerViewComposer();
        $this->registerPartialComposers();
        $this->registerSitemaps();
    }

    /**
     * Add the storefront catalogue to the core sitemap index.
     */
    protected function registerSitemaps(): void
    {
        Sitemap::register('products', ProductTranslation::class);
        Sitemap::register('product-categories', CategoryTranslation::class);
    }

    /**
     * Register the sidebars widgets can be assigned to.
     */
    protected function registerSidebars(): void
    {
        Sidebar::make('sidebar', fn () => [
            'label' => __('frontend.sidebar_main'),
            'description' => __('frontend.sidebar_main_description'),
        ]);
    }

    /**
     * Register the widgets of the public site. Each widget exposes a
     * component key plus a resolver whose payload the Blade partials
     * render server-side.
     */
    protected function registerWidgets(): void
    {
        Widget::make('categories', fn () => [
            'label' => __('frontend.widget_categories'),
            'description' => __('frontend.widget_categories_description'),
            'view' => 'frontend.components.widgets.categories',
            'component' => 'Widgets/Categories',
            'only' => ['sidebar'],
            'data' => fn (): array => [
                'categories' => app(SidebarData::class)
                    ->categories()
                    ->map(fn ($category) => PostPresenter::category($category))
                    ->values()
                    ->all(),
            ],
        ]);

        Widget::make('recent-posts', fn () => [
            'label' => __('frontend.widget_recent_posts'),
            'description' => __('frontend.widget_recent_posts_description'),
            'view' => 'frontend.components.widgets.recent-posts',
            'component' => 'Widgets/RecentPosts',
            'only' => ['sidebar'],
            'defaults' => ['limit' => 5],
            'data' => fn (ThemeSidebar $sidebar, array $data): array => [
                'posts' => $this->presentPosts(
                    app(SidebarData::class)->recent((int) ($data['limit'] ?? 5))
                ),
            ],
        ]);

        Widget::make('popular-posts', fn () => [
            'label' => __('frontend.widget_popular_posts'),
            'description' => __('frontend.widget_popular_posts_description'),
            'view' => 'frontend.components.widgets.popular-posts',
            'component' => 'Widgets/PopularPosts',
            'only' => ['sidebar'],
            'defaults' => ['limit' => 5],
            'data' => fn (ThemeSidebar $sidebar, array $data): array => [
                'posts' => $this->presentPosts(
                    app(SidebarData::class)->popular((int) ($data['limit'] ?? 5))
                ),
            ],
        ]);
    }

    /**
     * Editable navigation locations exposed in the admin menu builder.
     */
    protected function registerNavLocations(): void
    {
        foreach (['primary', 'footer_support', 'footer_policy'] as $location) {
            NavMenu::make($location, fn () => [
                'label' => __('frontend.nav_'.$location),
                'description' => __('frontend.nav_'.$location.'_description'),
            ]);
        }
    }

    /**
     * Content sources the menu builder can pull store items from.
     */
    protected function registerMenuBoxes(): void
    {
        MenuBox::make('product-categories', CategoryMenuSource::class, fn () => [
            'label' => __('frontend.menu_box_categories'),
            'icon' => 'folder-tree',
            'field' => 'name',
            'priority' => 30,
        ]);

        MenuBox::make('products', ProductMenuSource::class, fn () => [
            'label' => __('frontend.menu_box_products'),
            'icon' => 'shopping-bag',
            'field' => 'name',
            'priority' => 40,
        ]);
    }

    /**
     * Register the page templates the homepage builder can assign to a page,
     * mapping each template to the containers its blocks are placed in.
     */
    protected function registerPageTemplates(): void
    {
        PageTemplate::make('landing', fn () => [
            'label' => __('frontend.page_template_landing'),
            'blocks' => [
                'content' => __('frontend.page_container_content'),
            ],
        ]);
    }

    /**
     * Register the blocks available to the page templates, with
     * the frontend component and data resolver used to render each block.
     */
    protected function registerPageBlocks(): void
    {
        $blocks = [
            'hero' => [],
            'policies' => [],
            'hot_products' => [
                'data' => fn (PageBlockModel $block, array $data): array => [
                    'products' => ProductPresenter::collection($this->chosenProducts(
                        'hot_product_slugs',
                        $this->blockLimit($data, 'hot_limit'),
                    )),
                ],
            ],
            'product_tabs' => [
                'data' => fn (PageBlockModel $block, array $data): array => [
                    'tabs' => $this->productTabs($this->blockLimit($data, 'catalog_limit')),
                ],
            ],
            'posts' => [
                'data' => fn (PageBlockModel $block, array $data): array => [
                    'posts' => $this->presentPosts($this->postsForBlock($data)),
                ],
            ],
        ];

        foreach ($blocks as $key => $options) {
            $view = str_replace('_', '-', $key);

            PageBlock::make($key, fn () => $options + [
                'label' => __('frontend.page_block_'.$key),
                'view' => 'frontend.components.blocks.'.$view,
                'component' => 'Blocks/'.str_replace(' ', '', ucwords(str_replace('_', ' ', $key))),
                'translatable' => ['title', 'description'],
            ]);
        }
    }

    /**
     * @return Collection<int, Product>
     */
    protected function latestProducts(int $limit): Collection
    {
        return Product::query()
            ->published()
            ->with(['translations', 'variants', 'categories.translations'])
            ->latest()
            ->limit(max(1, $limit))
            ->get();
    }

    /**
     * Products chosen by slug in a customizer setting, else the latest ones.
     *
     * @return Collection<int, Product>
     */
    protected function chosenProducts(string $setting, int $limit): Collection
    {
        $slugs = array_values(array_filter(array_map('trim', explode(',', (string) theme_setting($setting)))));

        if ($slugs === []) {
            return $this->latestProducts($limit);
        }

        return $this->productQuery()
            ->whereHas('translations', fn ($query) => $query->whereIn('slug', $slugs))
            ->get()
            ->sortBy(fn (Product $product): int => (int) $product->translations
                ->map(fn ($translation) => array_search($translation->slug, $slugs, true))
                ->filter(fn ($position) => $position !== false)
                ->min())
            ->take(max(1, $limit))
            ->values();
    }

    protected function productQuery(): Builder
    {
        return Product::query()
            ->published()
            ->with(['translations', 'variants', 'categories.translations']);
    }

    /**
     * A block's own limit wins over the customizer count.
     *
     * @param  array<string, mixed>  $data
     */
    protected function blockLimit(array $data, string $setting): int
    {
        $limit = (int) ($data['limit'] ?? 0) ?: (int) theme_setting($setting);

        return min(40, max(1, $limit ?: (int) self::SETTING_DEFAULTS[$setting]));
    }

    /**
     * "All" followed by one tab per chosen (or top level) category that has products.
     *
     * @return array<int, array<string, mixed>>
     */
    protected function productTabs(int $limit): array
    {
        $tabs = [[
            'key' => 'all',
            'name' => __('frontend.all'),
            'url' => home_url('collections/all', app()->getLocale()),
            'products' => ProductPresenter::collection($this->latestProducts($limit)),
        ]];

        $slugs = array_values(array_filter(array_map('trim', explode(',', (string) theme_setting('tab_categories')))));

        $categories = Category::query()
            ->with('translations')
            ->when(
                $slugs === [],
                fn ($query) => $query->whereNull('parent_id'),
                fn ($query) => $query->whereHas('translations', fn ($query) => $query->whereIn('slug', $slugs)),
            )
            ->orderBy('position')
            ->orderBy('created_at')
            ->limit(8)
            ->get();

        foreach ($categories as $category) {
            $products = $this->productQuery()
                ->whereHas('categories', fn ($query) => $query->whereKey($category->getKey()))
                ->latest()
                ->limit($limit)
                ->get();

            if ($products->isEmpty()) {
                continue;
            }

            $card = CategoryPresenter::card($category);

            $tabs[] = [
                'key' => (string) $category->getKey(),
                'name' => $card['name'],
                'url' => $card['url'],
                'products' => ProductPresenter::collection($products),
            ];
        }

        return $tabs;
    }

    /**
     * Data for the shop sidebar and the footer news list.
     */
    protected function registerPartialComposers(): void
    {
        view()->composer('frontend.components.shop-sidebar', function ($view): void {
            $view->with('sidebarRooms', CategoryPresenter::tree());
            $view->with('latestProducts', ProductPresenter::collection($this->latestProducts(5)));
        });
    }

    /**
     * @param  Collection<int, Post>  $posts
     * @return array<int, array<string, mixed>>
     */
    protected function presentPosts(Collection $posts): array
    {
        return $posts
            ->map(fn (Post $post) => PostPresenter::post($post))
            ->values()
            ->all();
    }

    /**
     * @param  array<string, mixed>  $data
     * @return Collection<int, Post>
     */
    protected function postsForBlock(array $data): Collection
    {
        $limit = (int) ($data['limit'] ?? 6);

        return Post::query()
            ->published()
            ->with(['translations', 'categories.translations', 'author'])
            ->latest()
            ->limit(max(1, $limit))
            ->get();
    }

    /**
     * Register the theme settings the customizer exposes.
     */
    protected function registerThemeSettings(): void
    {
        foreach ($this->customizeSections() as $section) {
            foreach ($section['controls'] as $key => $type) {
                ThemeSetting::make($key)
                    ->label(__('frontend.customize_'.$key))
                    ->type('string')
                    ->default(self::SETTING_DEFAULTS[$key] ?? null)
                    ->add();
            }
        }

        ThemeSetting::make('home_page')
            ->label(__('frontend.customize_home_page'))
            ->type('string')
            ->default(null)
            ->add();
    }

    /**
     * Customizer sections and their controls.
     *
     * @return array<string, array{priority: int, controls: array<string, string>}>
     */
    protected function customizeSections(): array
    {
        $texts = fn (array $keys): array => array_combine($keys, array_map(fn (string $key) => StoreContent::TEXTS[$key], $keys));
        $numbered = fn (int $count, Closure $controls): array => array_merge(...array_map($controls, range(1, $count)));

        return [
            'store_header' => [
                'priority' => 10,
                'controls' => $texts(['announcement', 'hotline_label']) + ['hotline' => 'text'],
            ],
            'store_hero' => [
                'priority' => 12,
                'controls' => $numbered(3, fn (int $n): array => ["hero_image_{$n}" => 'image']
                    + $texts(["hero_script_{$n}", "hero_title_{$n}"]))
                    + $texts(['hero_cta_label'])
                    + ['hero_cta_url' => 'text'],
            ],
            'store_policies' => [
                'priority' => 14,
                'controls' => $numbered(4, fn (int $n): array => ["policy_icon_{$n}" => 'image']
                    + $texts(["policy_title_{$n}", "policy_text_{$n}"])),
            ],
            'store_products' => [
                'priority' => 16,
                'controls' => [
                    'hot_product_slugs' => 'text',
                    'hot_limit' => 'text',
                    'tab_categories' => 'text',
                    'catalog_limit' => 'text',
                ] + $texts(['view_more_label']),
            ],
            'store_features' => [
                'priority' => 18,
                'controls' => ['quick_view' => 'text', 'floating_cart' => 'text', 'home_widgets' => 'text'],
            ],
            'store_footer' => [
                'priority' => 20,
                'controls' => $texts(['address']) + ['email' => 'text', 'contact_form' => 'text']
                    + $texts(['contact_button', 'footer_note'])
                    + ['social_facebook' => 'text', 'social_instagram' => 'text', 'social_youtube' => 'text'],
            ],
        ];
    }

    /**
     * Register the customizer panels of the public site.
     */
    protected function registerCustomizePanels(): void
    {
        Customize::register(function (CustomizeBuilder $customize): void {
            $customize->addSection('home_page_settings', [
                'title' => __('admin.customize.home_page'),
                'priority' => 1,
            ]);

            $customize->addControl(new CustomizeControl('home_page', [
                'label' => __('admin.customize.home_page'),
                'section' => 'home_page_settings',
                'settings' => 'home_page',
                'type' => 'homepage',
                'is_theme' => true,
            ]));

            $customize->addSection('widgets', [
                'title' => __('admin.customize.widgets_title'),
                'priority' => 3,
            ]);

            $customize->addControl(new CustomizeControl('widgets', [
                'label' => __('admin.customize.widgets_title'),
                'section' => 'widgets',
                'settings' => 'widgets',
                'type' => 'widgets',
                'is_theme' => true,
            ]));

            $sections = $this->customizeSections();

            foreach ($sections as $sectionKey => $section) {
                $customize->addSection($sectionKey, [
                    'title' => __('frontend.customize_'.$sectionKey),
                    'priority' => $section['priority'],
                ]);

                foreach ($section['controls'] as $controlKey => $type) {
                    $customize->addControl(new CustomizeControl($controlKey, [
                        'label' => __('frontend.customize_'.$controlKey),
                        'section' => $sectionKey,
                        'settings' => $controlKey,
                        'type' => $type,
                        'is_theme' => true,
                    ]));
                }
            }
        });
    }

    /**
     * Share the storefront shell data with every public layout render,
     * including error pages resolved outside FrontendController.
     */
    protected function registerViewComposer(): void
    {
        view()->composer(['frontend.layout', 'errors.404'], function ($view): void {
            $data = $view->getData();

            if (! isset($data['siteName'])) {
                $view->with('siteName', app(BrandData::class)->name());
            }

            if (! isset($data['siteLogo'])) {
                $view->with('siteLogo', app(BrandData::class)->logoUrl());
            }

            if (! isset($data['messages'])) {
                $view->with('messages', trans('frontend'));
            }

            if (! isset($data['navMenu'])) {
                $navigation = app(NavigationData::class);
                $view->with('navMenu', $navigation->menu('primary'));
                $view->with('footerSupportNav', $navigation->menu('footer_support'));
                $view->with('footerPolicyNav', $navigation->menu('footer_policy'));
            }

            if (! isset($data['paymentNames'])) {
                $view->with('paymentNames', PaymentMethod::query()
                    ->with('translations')
                    ->where('is_active', true)
                    ->orderBy('position')
                    ->get()
                    ->map(fn (PaymentMethod $method) => $method->translate(app()->getLocale(), true)?->name)
                    ->filter()
                    ->values()
                    ->all());
            }

            if (! isset($data['cart'])) {
                $view->with('cart', app(CartManager::class)->summary());
            }

            if (! isset($data['flash'])) {
                $view->with('flash', [
                    'success' => session('success'),
                    'error' => session('error'),
                    'warning' => session('warning'),
                ]);
            }

            if (! isset($data['sidebarWidgets'])) {
                $view->with('sidebarWidgets', []);
            }
        });
    }
}
