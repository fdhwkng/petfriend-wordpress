import test from 'node:test';
import assert from 'node:assert/strict';
import { createRequire } from 'node:module';
import { createServer } from 'node:http';
const require = createRequire(import.meta.url);
const handler = require('../api/vercel.js');
test('unconfigured store rejects checkout without accepting or persisting an order', async () => {
  const original = process.env.PASSWORD;
  delete process.env.PASSWORD;
  const server = createServer(handler);
  await new Promise(resolve=>server.listen(0,'127.0.0.1',resolve));
  try {
    const result = await fetch(`http://127.0.0.1:${server.address().port}/sifaris/`,{method:'POST',body:'billing_email=fixture@example.test'});
    const body = await result.text();
    assert.equal(result.status,503);
    assert.match(result.headers.get('Cache-Control'),/no-store/);
    assert.match(result.headers.get('X-Robots-Tag'),/noindex/);
    assert.match(body,/Hazırda sifariş qəbul edilmir/);
    assert.doesNotMatch(body,/fixture@example.test|PASSWORD|USERNAME/);
  } finally {
    await new Promise(resolve=>server.close(resolve));
    if (original !== undefined) process.env.PASSWORD=original;
  }
});
