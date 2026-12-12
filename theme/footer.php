<footer class="site-footer"><div class="wrap"><div class="footer-grid">
<div><img class="footer-logo" src="<?php echo esc_url(pf_asset('petfriend-logo-c-lockup.svg')); ?>" alt="Petfriend" width="190"><p>Ev dostlarınızın sağlam, xoşbəxt və rahat həyatı üçün seçilmiş məhsullar.</p></div>
<div><strong>Mağaza</strong><a href="<?php echo esc_url(pf_shop_url()); ?>">Bütün məhsullar</a><a href="<?php echo esc_url(home_url('/sebet/')); ?>">Səbət</a><a href="<?php echo esc_url(home_url('/hesabim/')); ?>">Hesabım</a></div>
<div><strong>Müştəri xidməti</strong><a href="<?php echo esc_url(home_url('/catdirilma/')); ?>">Çatdırılma və ödəniş</a><a href="<?php echo esc_url(home_url('/elaqe/')); ?>">Əlaqə</a><a href="<?php echo esc_url(home_url('/mexfilik/')); ?>">Məxfilik siyasəti</a></div>
</div><div class="copyright">© <?php echo esc_html(wp_date('Y')); ?> Petfriend. Bütün hüquqlar qorunur.<?php if (wp_get_environment_type() !== 'production') echo ' · Ayrıca sınaq mühiti'; ?></div></div></footer>
<?php wp_footer(); ?></body></html>
