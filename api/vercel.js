const required = ['DATABASE', 'USERNAME', 'PASSWORD', 'HOST', 'WP_HOME', 'WP_AUTH_SEED', 'SERVERLESSWP_STREAM_VERCEL_STORE_ID'];
let wordpress;
const unavailable = '<!doctype html><html lang="az"><meta charset="utf-8"><meta name="viewport" content="width=device-width"><title>Petfriend — sınaq mağazası hazırlanır</title><style>body{font:18px system-ui;background:#f4f8fb;color:#18354c;max-width:760px;margin:12vh auto;padding:30px}img{width:240px}h1{font-size:36px}p{line-height:1.7}strong{color:#c9540e}</style><img src="/assets/petfriend-logo-c-lockup.svg" alt="Petfriend"><h1>Sınaq mağazası hazırlanır</h1><p>WordPress + WooCommerce üçün ayrıca sınaq mühiti. Baza bağlantısı tamamlandıqdan sonra mağaza açılacaq.</p><p><strong>Hazırda sifariş qəbul edilmir.</strong></p></html>';
async function handler(req, res) {
  res.setHeader('X-Robots-Tag', 'noindex, nofollow');
  res.setHeader('Cache-Control', 'private, no-store');
  if (required.some(key => !process.env[key])) {
    res.statusCode = 503;
    res.setHeader('Content-Type', 'text/html; charset=utf-8');
    return res.end(unavailable);
  }
  try {
    let body;
    if (req.body !== undefined) {
      const form = String(req.headers['content-type'] || '').startsWith('application/x-www-form-urlencoded');
      body = Buffer.isBuffer(req.body) ? req.body : Buffer.from(typeof req.body === 'string' ? req.body : form ? new URLSearchParams(req.body).toString() : JSON.stringify(req.body));
    } else {
      const chunks = []; let size = 0;
      for await (const chunk of req) {
        size += chunk.length;
        if (size > 4_000_000) { res.statusCode = 413; return res.end('Fayl 4 MB-dan kiçik olmalıdır.'); }
        chunks.push(chunk);
      }
      body = Buffer.concat(chunks);
    }
    if (body.length > 4_000_000) { res.statusCode = 413; return res.end('Fayl 4 MB-dan kiçik olmalıdır.'); }
    const event = { httpMethod:req.method, path:req.url, headers:{...req.headers}, body:body.toString('base64'), isBase64Encoded:true };
    if (body.length) event.headers['content-length'] = String(body.length);
    wordpress ||= require('serverlesswp/wordpress').handler;
    const response = await wordpress(event, {});
    res.statusCode = response.statusCode;
    for (const [key,value] of Object.entries(response.headers || {})) {
      if (!['cache-control','x-robots-tag','transfer-encoding','connection'].includes(key.toLowerCase())) res.setHeader(key,value);
    }
    const cookies = response.multiValueHeaders?.['set-cookie'] || response.cookies;
    if (cookies) res.setHeader('Set-Cookie',cookies);
    return res.end(response.isBase64Encoded ? Buffer.from(response.body || '', 'base64') : response.body || '');
  } catch (error) {
    console.error('WordPress request failed:',error.name);
    res.statusCode = 503;
    return res.end('Mağaza hazırda əlçatan deyil. Yenidən cəhd edin.');
  }
}
module.exports = handler;
