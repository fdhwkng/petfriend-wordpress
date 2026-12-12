<?php
defined('ABSPATH') || exit;
add_action('after_setup_theme', function () {
    add_theme_support('title-tag');
    add_theme_support('post-thumbnails');
    add_theme_support('woocommerce');
    add_theme_support('wc-product-gallery-zoom');
    add_theme_support('wc-product-gallery-slider');
    add_theme_support('wc-product-gallery-lightbox');
    add_theme_support('html5', ['search-form', 'gallery', 'caption', 'style', 'script']);
});
add_action('wp_enqueue_scripts', function () { wp_enqueue_style('petfriend', get_stylesheet_uri(), [], '1.0.0'); });
add_filter('loop_shop_columns', fn() => 4);
add_filter('loop_shop_per_page', fn() => 12);
function pf_asset($name) { return get_template_directory_uri().'/assets/'.$name; }
function pf_shop_url() { return function_exists('wc_get_page_permalink') ? wc_get_page_permalink('shop') : home_url('/mehsullar/'); }
function pf_categories() {
    if (!taxonomy_exists('product_cat')) return [];
    $terms = get_terms(['taxonomy'=>'product_cat','hide_empty'=>false,'parent'=>0,'exclude'=>[get_option('default_product_cat')]]);
    return is_wp_error($terms) ? [] : $terms;
}
function pf_category_image($name) {
    $images = ['Pişiklər'=>'cats.webp','İtlər'=>'dogs.webp','Quşlar'=>'birds.webp','Balıqlar'=>'fish.webp','Kiçik heyvanlar'=>'small-animals.webp'];
    return pf_asset('categories/'.($images[$name] ?? 'food.webp'));
}
// Translate the short storefront actions while retaining WooCommerce's native validation and lifecycle.
add_filter('gettext', function ($translation, $text, $domain) {
    if ($domain !== 'woocommerce' || is_admin()) return $translation;
    $copy = ['Add to cart'=>'Səbətə əlavə et','View cart'=>'Səbətə bax','Cart'=>'Səbət','Checkout'=>'Sifariş',
      'Proceed to checkout'=>'Sifarişi tamamla','Place order'=>'Sifarişi göndər','Update cart'=>'Səbəti yenilə',
      'Product'=>'Məhsul','Price'=>'Qiymət','Quantity'=>'Say','Subtotal'=>'Ara cəm','Total'=>'Cəmi',
      'Billing details'=>'Çatdırılma məlumatları','First name'=>'Ad','Last name'=>'Soyad','Company name'=>'Şirkət adı',
      'Country / Region'=>'Ölkə / Region','Street address'=>'Ünvan','Town / City'=>'Şəhər','State / County'=>'Bölgə',
      'Postcode / ZIP'=>'Poçt indeksi','Phone'=>'Telefon','Email address'=>'E-poçt','Your order'=>'Sifarişiniz',
      'Order notes'=>'Sifariş qeydi','Additional information'=>'Əlavə məlumat','Description'=>'Təsvir',
      'Related products'=>'Oxşar məhsullar','Category:'=>'Kateqoriya:','Categories:'=>'Kateqoriyalar:',
      'Search products…'=>'Məhsul axtarın…','Default sorting'=>'Standart sıralama','Sort by latest'=>'Ən yenilər',
      'Sort by price: low to high'=>'Ucuzdan bahaya','Sort by price: high to low'=>'Bahadan ucuza',
      'Cash on delivery'=>'Çatdırılma zamanı ödəniş','Pay with cash upon delivery.'=>'Çatdırılma zamanı nağd ödəniş.',
      'Coupon code'=>'Kupon kodu','Apply coupon'=>'Kuponu tətbiq et','Cart totals'=>'Səbət cəmi',
      'Shipping'=>'Çatdırılma','Free shipping'=>'Pulsuz çatdırılma','Return to shop'=>'Mağazaya qayıt',
      'Order received'=>'Sifariş qəbul edildi','Thank you. Your order has been received.'=>'Təşəkkür edirik. Sifarişiniz qəbul edildi.',
      'Order details'=>'Sifariş məlumatları','Order number:'=>'Sifariş nömrəsi:','Date:'=>'Tarix:',
      'Total:'=>'Cəmi:','Subtotal:'=>'Ara cəm:','Shipping:'=>'Çatdırılma:','Payment method:'=>'Ödəniş üsulu:',
      'Note:'=>'Qeyd:','Billing address'=>'Ödəniş ünvanı','Shipping address'=>'Çatdırılma ünvanı',
      'Ship to a different address?'=>'Başqa ünvana çatdırılsın?','Apartment, suite, unit, etc.'=>'Mənzil, mərtəbə və s.',
      'Have a coupon?'=>'Kuponunuz var?','Enter your coupon code'=>'Kupon kodunu daxil edin',
      '%s in stock'=>'%s ədəd stokda','Only %s left in stock'=>'Stokda yalnız %s ədəd qalıb',
      'Out of stock'=>'Stokda yoxdur','In stock'=>'Stokda var','Reviews'=>'Rəylər',
      'There are no reviews yet.'=>'Hələ rəy yoxdur.','Sort by popularity'=>'Populyarlığa görə',
      'Sort by average rating'=>'Reytinqə görə'];
    return $copy[$text] ?? $translation;
}, 10, 3);
