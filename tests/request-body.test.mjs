import test from 'node:test';
import assert from 'node:assert/strict';
import { createRequire } from 'node:module';
const { encodeParsedBody } = createRequire(import.meta.url)('../lib/request-body');
test('WooCommerce duplicate nonce and taxonomy keys survive Vercel parsing',()=>{
  const original = 'woocommerce_meta_nonce=first&woocommerce_meta_nonce=second&product_cat%5B%5D=17&product_cat%5B%5D=18&_regular_price=12.34&post_title=Pi%C5%9Fikl%C9%99r';
  const parsed = {};
  for (const [key,value] of new URLSearchParams(original)) {
    if (Object.hasOwn(parsed,key)) parsed[key] = [parsed[key],value].flat();
    else parsed[key] = value;
  }
  const forwarded = new URLSearchParams(encodeParsedBody(parsed,'application/x-www-form-urlencoded').toString());
  assert.deepEqual([...forwarded], [...new URLSearchParams(original)]);
  assert.equal(forwarded.getAll('woocommerce_meta_nonce').at(-1),'second');
});
test('binary multipart upload body remains byte-exact',()=>{
  const body = Buffer.from([0,255,128,13,10,45,45]);
  assert.deepEqual(encodeParsedBody(body,'multipart/form-data; boundary=fixture'),body);
});
