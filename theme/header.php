<!doctype html>
<html <?php language_attributes(); ?>>
<head><meta charset="<?php bloginfo('charset'); ?>"><meta name="viewport" content="width=device-width, initial-scale=1"><?php wp_head(); ?></head>
<body <?php body_class(); ?>><?php wp_body_open(); ?>
<a class="skip-link" href="#main">Əsas məzmuna keç</a>
<?php if (wp_get_environment_type() !== 'production'): ?><div class="test-banner">Sınaq mağazası · Sifarişlər sınaq üçündür</div><?php endif; ?>
<div class="topline">Ev dostlarınız üçün keyfiyyətli məhsullar və qayğı</div>
<header class="site-header">
  <div class="wrap header-main">
    <a class="brand" href="<?php echo esc_url(home_url('/')); ?>"><img src="<?php echo esc_url(pf_asset('petfriend-logo-c-lockup.svg')); ?>" alt="Petfriend — ana səhifə" width="240" height="70"></a>
    <form class="search" role="search" method="get" action="<?php echo esc_url(home_url('/')); ?>">
      <label class="screen-reader-text" for="search-products">Məhsul axtarın</label><input id="search-products" type="search" name="s" value="<?php echo esc_attr(get_search_query()); ?>" placeholder="Ev dostunuz üçün nə axtarırsınız?"><input type="hidden" name="post_type" value="product"><button type="submit">Axtar</button>
    </form>
    <a class="cart-link" href="<?php echo esc_url(function_exists('wc_get_cart_url') ? wc_get_cart_url() : home_url('/sebet/')); ?>">Səbət <span><?php echo function_exists('WC') && WC()->cart ? absint(WC()->cart->get_cart_contents_count()) : 0; ?></span></a>
  </div>
  <nav class="wrap nav-row" aria-label="Əsas menyu">
    <details><summary>☰ Kateqoriyalar</summary><div class="category-menu"><?php foreach (pf_categories() as $term): ?><a href="<?php echo esc_url(get_term_link($term)); ?>"><?php echo esc_html($term->name); ?></a><?php endforeach; ?></div></details>
    <a href="<?php echo esc_url(home_url('/')); ?>">Ana səhifə</a><a href="<?php echo esc_url(pf_shop_url()); ?>">Məhsullar</a><a href="<?php echo esc_url(home_url('/catdirilma/')); ?>">Çatdırılma və ödəniş</a><a href="<?php echo esc_url(home_url('/elaqe/')); ?>">Əlaqə</a>
  </nav>
</header>
