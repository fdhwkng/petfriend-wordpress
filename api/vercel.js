const required = ['DATABASE', 'USERNAME', 'PASSWORD', 'HOST', 'WP_HOME', 'WP_AUTH_SEED', 'SERVERLESSWP_STREAM_VERCEL_STORE_ID'];
let wordpress;
async function handler(event, context, callback) {

  const missing = required.filter(key => !process.env[key]);
  if (missing.length) {
    return { statusCode: 503, headers: { 'Content-Type': 'text/html; charset=utf-8', 'Cache-Control': 'no-store', 'X-Robots-Tag': 'noindex, nofollow' }, body:


    '<!doctype html><html lang="az"><meta charset="utf-8"><meta name="viewport" content="width=device-width"><title>Petfriend — sınaq mağazası hazırlanır</title><style>body{font:18px system-ui;background:#f4f8fb;color:#18354c;max-width:760px;margin:12vh auto;padding:30px}img{width:240px}h1{font-size:36px}p{line-height:1.7}strong{color:#c9540e}</style><img src="/assets/petfriend-logo-c-lockup.svg" alt="Petfriend"><h1>Sınaq mağazası hazırlanır</h1><p>WordPress + WooCommerce üçün ayrıca sınaq mühiti. Baza bağlantısı tamamlandıqdan sonra mağaza açılacaq.</p><p><strong>Hazırda sifariş qəbul edilmir.</strong></p></html>' }; 
  }
  // Keep authenticated pages, carts, checkout, Store API and nonces out of CDN caches.

  wordpress ||= require('serverlesswp/wordpress').handler;
  const response = await wordpress(event, context, callback);
  response.headers = { ...response.headers, 'cache-control': 'private, no-store', 'x-robots-tag': 'noindex, nofollow' };
  return response;
}
module.exports = handler;
module.exports.handler = handler;

