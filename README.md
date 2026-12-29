# Beauty Shop — Digbly CMS Template

A cosmetics and skincare storefront for [Digbly CMS](https://github.com/digbly/cms) with a landing-style home page. The demo shop, *Mornbloom*, is invented.

## Features

- Home page built from page blocks: three-slide hero, service promise strip, "best picks" carousel, product grid with category tabs and a "view more" button. A blog posts block can be added.
- Quick view dialog, one-tap add to cart, floating cart button and slide-over cart.
- Footer contact form that emails the store address.
- Catalogue with filters, product pages, reviews, cart, promo codes and checkout (via [digbly/ecommerce](https://github.com/digbly/ecommerce-module)).
- Blog, static pages, search and error pages.
- English and Vietnamese, responsive, Tailwind CSS 4.

## Setup

```bash
git clone git@github.com:digbly/beauty-shop.git
cd beauty-shop
touch database/database.sqlite    # composer setup needs the file to exist
composer setup
pnpm install && pnpm run build
php artisan storage:link
php artisan db:seed              # test@example.com / password
php artisan demo:seed            # bilingual demo store, safe to run again
php artisan permission:generate
php artisan make:user --super-admin
php artisan serve
```

The contact form uses your mail settings. With the default `MAIL_MAILER=log`, messages are only written to the log, so configure real mail before going live.

## Editing from the admin panel

| What | Where |
| --- | --- |
| Home page sections, order and headings | Customize → Home page |
| Announcement, hotline | Customize → Header |
| Slide images, titles, button | Customize → Homepage slider |
| Promise strip texts and icons | Customize → Service promises |
| Best picks products and count, tab categories and count, button label | Customize → Homepage products |
| Quick view, floating cart, home sidebar widgets | Customize → Store features |
| Address, email, contact form, social links, footer note | Customize → Footer & contact |
| Header menu and footer links | Menus (three locations) |
| Sidebar widgets on content pages | Customize → Widgets |
| Products, categories, coupons, payment, shipping | Shop |
| Journal posts and thumbnails | Blog |

Copy left empty in the customizer falls back to the translated default in `resources/lang`. A value typed in the customizer is shown in every language.

## Images

Demo photographs are CC0, CC BY or CC BY-SA. Keep the credits in [database/data/beauty-shop/SOURCES.md](database/data/beauty-shop/SOURCES.md) if you reuse them.

## Development

```bash
php artisan test
vendor/bin/pint --test app tests database routes config resources bootstrap/app.php
pnpm run build
```

## License

Based on Digbly CMS, released under the Common Public Attribution License 1.0 (CPAL-1.0). See [LICENSE](LICENSE). Photographs keep their own licences, listed above.
