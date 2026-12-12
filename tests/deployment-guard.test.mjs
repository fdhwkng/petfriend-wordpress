import test from 'node:test';
import assert from 'node:assert/strict';
import { createRequire } from 'node:module';
const require = createRequire(import.meta.url);
const { handler } = require('../api/vercel.js');
test('unconfigured store rejects checkout without accepting or persisting an order', async () => {
  const original = process.env.PASSWORD;
  delete process.env.PASSWORD;
  try {
    const result = await handler({httpMethod:'POST',path:'/sifaris/',body:'billing_email=fixture@example.test'}, {});
    assert.equal(result.statusCode,503);
    assert.match(result.headers['Cache-Control'],/no-store/);
    assert.match(result.headers['X-Robots-Tag'],/noindex/);
    assert.match(result.body,/Hazırda sifariş qəbul edilmir/);
    assert.doesNotMatch(result.body,/fixture@example.test|PASSWORD|USERNAME/);
  } finally {
    if (original !== undefined) process.env.PASSWORD=original;
  }
});
