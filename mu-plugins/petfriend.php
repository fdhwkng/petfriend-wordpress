<?php
/** Plugin Name: Petfriend Test Store Setup
 * Description: Authenticated, resumable WooCommerce setup and fixture importer for this isolated store.
 */
defined('ABSPATH') || exit;
// Leave room for multipart overhead under Vercel's 4 MB request body guard.
add_filter('upload_size_limit', fn($bytes) => min($bytes, 3500000));
// The TiDB compatibility trial failed the concurrent stock reservation gate.
// Keep checkout closed until HOST points to a real MySQL/MariaDB service.
add_action('woocommerce_after_checkout_validation', function ($data, $errors) {
    if (str_contains(DB_HOST, 'tidbcloud.com')) $errors->add('pf_test_checkout_unavailable','Sınaq sifarişi müvəqqəti əlçatan deyil. Bir qədər sonra yenidən cəhd edin.');
}, 10, 2);
function pf_static_asset_url($url) {
    if (str_contains($url, '/pf-static/')) return $url;
    return preg_replace('#/(wp-includes|wp-admin|wp-content/(?:themes|plugins))(/.*)$#', '/pf-static/$1$2', $url);
}
add_filter('includes_url','pf_static_asset_url');
add_filter('template_directory_uri','pf_static_asset_url');
add_filter('stylesheet_directory_uri','pf_static_asset_url');
add_filter('plugins_url',function ($url) { return preg_match('/\.php(?:\?|$)/',$url) ? $url : pf_static_asset_url($url); });
foreach (['style_loader_src','script_loader_src'] as $hook) add_filter($hook,'pf_static_asset_url');
add_filter('admin_url',function ($url) { return preg_match('#/wp-admin/(?:css|js|images)/#',$url) ? pf_static_asset_url($url) : $url; });
add_action('send_headers', function () { if (wp_get_environment_type() !== 'production') header('X-Robots-Tag: noindex, nofollow'); });
add_filter('wp_robots', function ($robots) { if (wp_get_environment_type() !== 'production') { $robots['noindex']=true; $robots['nofollow']=true; } return $robots; });
add_filter('pre_wp_mail', function ($value) { return wp_get_environment_type() === 'production' ? $value : true; });
add_action('init', function () {
    // TiDB does not support SQL_CALC_FOUND_ROWS. Preserve normal WP pagination using a count query.
    if (!str_contains(DB_HOST, 'tidbcloud.com')) return;
    global $wpdb;
    // TiDB 8.3+ promotes MySQL shared locks to real exclusive locks. Do not
    // enable noop functions: WooCommerce stock reservations need actual locks.
    if (false === $wpdb->query('SET SESSION tidb_enable_shared_lock_promotion = ON')) {
        wp_die('Stok rezervasiyası üçün baza kilidləməsi qurula bilmədi.', 'Baza uyğunluğu', ['response'=>503]);
    }
    add_filter('posts_clauses', function ($clauses, $query) { $query->pf_clauses = $clauses; return $clauses; }, 10, 2);
    add_filter('posts_request', fn($sql) => str_replace('SQL_CALC_FOUND_ROWS ', '', $sql));
    add_filter('found_posts_query', function ($sql, $query) {
        global $wpdb;
        $c = $query->pf_clauses ?? null;
        if (!$c) return $sql;
        return "SELECT COUNT(DISTINCT {$wpdb->posts}.ID) FROM {$wpdb->posts} {$c['join']} WHERE 1=1 {$c['where']}";
    }, 10, 2);
});
add_action('admin_menu', function () { add_management_page('Petfriend quraşdırma','Petfriend quraşdırma','manage_options','petfriend-setup','pf_setup_screen'); });
function pf_fixture_products() { return json_decode(file_get_contents(WP_CONTENT_DIR.'/mu-plugins/petfriend-fixtures/products.json'), true) ?: []; }
function pf_setup_screen() {
    if (!current_user_can('manage_options')) return;
    echo '<div class="wrap"><h1>Petfriend sınaq mağazası</h1><p>Ayrıca sınaq bazası · AZN · Azərbaycan · Sınaq stok: 10 ədəd/məhsul · E-poçt göndərişi bağlıdır.</p>';
    echo '<p>Yalnız bu sınaq mağazasının səhifələrini və WooCommerce parametrlərini qurur. Məhsul şəkilləri ayrıca Blob saxlama sahəsinə yüklənir.</p><button class="button button-primary" id="pf-setup">Sınaq mağazasını qur və məhsulları əlavə et</button><pre id="pf-log" style="white-space:pre-wrap"></pre></div>';
    $data = ['url'=>admin_url('admin-ajax.php'),'nonce'=>wp_create_nonce('pf_setup'),'count'=>count(pf_fixture_products())];
    echo '<script>const pf='.wp_json_encode($data).';document.getElementById("pf-setup").onclick=async function(){this.disabled=true;const log=document.getElementById("pf-log");const run=async(step,index)=>{const response=await fetch(pf.url,{method:"POST",credentials:"same-origin",body:new URLSearchParams({action:"pf_setup",_ajax_nonce:pf.nonce,step,index})});const data=await response.json();if(!data.success)throw new Error(data.data?.message||"Quraşdırma alınmadı");log.textContent+=data.data.message+"\\n";};try{await run("settings",0);for(let i=0;i<pf.count;i++)await run("product",i);log.textContent+="Hazırdır. Mağazanı yeni səhifədə açın.";}catch(e){log.textContent+="Xəta: "+e.message+". Düyməni yenidən basmaqla davam etmək olar.";}this.disabled=false;};</script>';
}
add_action('wp_ajax_pf_setup', function () {
    check_ajax_referer('pf_setup');
    if (!current_user_can('manage_options') || wp_get_environment_type() === 'production') wp_send_json_error(['message'=>'Yalnız sınaq mühitində admin girişi ilə mümkündür.'],403);
    try {
        if (($_POST['step'] ?? '') === 'settings') {
            require_once ABSPATH.'wp-admin/includes/plugin.php';
            if (!is_plugin_active('woocommerce/woocommerce.php')) {
                $result = activate_plugin('woocommerce/woocommerce.php');
                if (is_wp_error($result)) throw new Exception($result->get_error_message());
            }
            switch_theme('petfriend');
            foreach (['blogname'=>'Petfriend','blogdescription'=>'Ev dostlarınız üçün hər şey bir məkanda','blog_public'=>'0','timezone_string'=>'Asia/Baku','woocommerce_currency'=>'AZN','woocommerce_default_country'=>'AZ','woocommerce_allowed_countries'=>'specific','woocommerce_specific_allowed_countries'=>['AZ'],'woocommerce_calc_taxes'=>'no','woocommerce_enable_guest_checkout'=>'yes','woocommerce_manage_stock'=>'yes','woocommerce_hold_stock_minutes'=>'30','woocommerce_demo_store'=>'no','woocommerce_coming_soon'=>'no'] as $key=>$value) update_option($key,$value);
            $pages = [
              ['home','Ana səhifə','',null],['mehsullar','Məhsullar','','woocommerce_shop_page_id'],
              ['sebet','Səbət','[woocommerce_cart]','woocommerce_cart_page_id'],['sifaris','Sifariş','[woocommerce_checkout]','woocommerce_checkout_page_id'],
              ['hesabim','Hesabım','[woocommerce_my_account]','woocommerce_myaccount_page_id'],
              ['catdirilma','Çatdırılma və ödəniş','Bu ayrıca sınaq mağazasıdır. Sınaq sifarişləri göndərilmir və real ödəniş tutulmur. Sınaqda pulsuz çatdırılma və çatdırılma zamanı ödəniş üsulu aktivdir.',null],
              ['elaqe','Əlaqə','Bu Petfriend WordPress + WooCommerce sınaq mağazasıdır. Bu mühitdə yalnız sınaq məlumatlarından istifadə edin.',null],
              ['mexfilik','Məxfilik siyasəti','Sınaq sifarişində qeyd etdiyiniz məlumatlar ayrıca sınaq bazasında saxlanılır. Bu mühitə real şəxsi və ödəniş məlumatları daxil etməyin.',null]
            ];
            foreach ($pages as [$slug,$title,$content,$option]) {
                $page = get_page_by_path($slug); $id = $page ? $page->ID : wp_insert_post(['post_type'=>'page','post_status'=>'publish','post_name'=>$slug,'post_title'=>$title,'post_content'=>$content],true);
                if (is_wp_error($id)) throw new Exception($id->get_error_message());
                if ($option) update_option($option,$id);
                if ($slug === 'home') { update_option('page_on_front',$id); update_option('show_on_front','page'); }
                if ($slug === 'mexfilik') update_option('wp_page_for_privacy_policy',$id);
            }
            update_option('woocommerce_cod_settings',['enabled'=>'yes','title'=>'Çatdırılma zamanı ödəniş','description'=>'Sınaq sifarişi — real ödəniş tutulmur.','instructions'=>'Bu sınaq sifarişidir.','enable_for_methods'=>[],'enable_for_virtual'=>'yes']);
            if (class_exists('WC_Shipping_Zone')) {
                $zone = new WC_Shipping_Zone(0); $methods = $zone->get_shipping_methods();
                if (!array_filter($methods,fn($method)=>$method->id==='free_shipping')) $zone->add_shipping_method('free_shipping');
            }
            update_option('permalink_structure','/%postname%/');
            flush_rewrite_rules(false);
            wp_send_json_success(['message'=>'WooCommerce, mövzu, səhifələr və sınaq ödənişi quruldu.']);
        }
        if (!class_exists('WC_Product_Simple')) throw new Exception('WooCommerce aktiv deyil. Yenidən cəhd edin.');
        $index = filter_var($_POST['index'] ?? -1,FILTER_VALIDATE_INT);
        $fixtures = pf_fixture_products();
        if ($index === false || !isset($fixtures[$index])) throw new Exception('Məhsul tapılmadı.');
        $item = $fixtures[$index]; $sku = 'PF-TEST-'.$item['id'];
        $id = wc_get_product_id_by_sku($sku);
        if ($id) { $product = wc_get_product($id); } else {
            $product = new WC_Product_Simple(); $product->set_name($item['name']); $product->set_slug($item['slug']);
            $product->set_sku($sku); $product->set_status('publish'); $product->set_regular_price((string)$item['price']);
            $product->set_description($item['description'] ?? ''); $product->set_short_description($item['shortDescription'] ?? '');
            $product->set_manage_stock(true); $product->set_stock_quantity(10); $product->set_featured(!empty($item['featured']));
            $term = term_exists($item['category'],'product_cat');
            if (!$term) $term = wp_insert_term($item['category'],'product_cat');
            if (!is_wp_error($term)) $product->set_category_ids([(int)(is_array($term)?$term['term_id']:$term)]);
            $product->save();
        }
        if (!$product->get_image_id() && !empty($item['fixtureImage'])) {
            require_once ABSPATH.'wp-admin/includes/file.php'; require_once ABSPATH.'wp-admin/includes/media.php'; require_once ABSPATH.'wp-admin/includes/image.php';
            $name = basename($item['fixtureImage']); $local = WP_CONTENT_DIR.'/mu-plugins/petfriend-fixtures/images/'.$name;
            $temp = wp_tempnam($name); if (!$temp || !copy($local,$temp)) throw new Exception('Şəkil hazırlana bilmədi.');
            $attachment = media_handle_sideload(['name'=>$name,'tmp_name'=>$temp],$product->get_id(),$item['name']);
            if (is_wp_error($attachment)) { @unlink($temp); throw new Exception($attachment->get_error_message()); }
            $product->set_image_id($attachment); $product->save();
        }
        wp_send_json_success(['message'=>($index+1).'/'.count($fixtures).' · '.$product->get_name()]);
    } catch (Throwable $e) { wp_send_json_error(['message'=>$e->getMessage()],500); }
});
