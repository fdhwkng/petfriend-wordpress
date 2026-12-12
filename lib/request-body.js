function encodeParsedBody(body, contentType = '') {
  if (Buffer.isBuffer(body)) return body;
  if (typeof body === 'string') return Buffer.from(body);
  if (contentType.startsWith('application/x-www-form-urlencoded')) {
    const fields = new URLSearchParams();
    // PHP keeps the last scalar and collects bracketed [] fields. Vercel's
    // parser represents repeated keys as arrays; joining them with commas
    // invalidates WooCommerce's repeated meta nonce and product taxonomy fields.
    for (const [name, value] of Object.entries(body)) {
      for (const item of Array.isArray(value) ? value : [value]) fields.append(name, item);
    }
    return Buffer.from(fields.toString());
  }
  return Buffer.from(JSON.stringify(body));
}
module.exports = { encodeParsedBody };
