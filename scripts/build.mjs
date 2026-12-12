import { createHash } from 'node:crypto';
import path from 'node:path';
import { mkdir, readFile, writeFile, cp, rm, access, readdir } from 'node:fs/promises';
import AdmZip from 'adm-zip';

const archives = [
  {name:'wordpress-7.2.zip', url:'https://wordpress.org/wordpress-7.2.zip', sha:'1c2cc8b25bf47aedc0bf5efcdd3188280cadab326ef40f2f90f84940517889a7'},
  {name:'woocommerce-11.3.2.zip', url:'https://downloads.wordpress.org/plugin/woocommerce.11.3.2.zip', sha:'fc14c4f29b37ce23074bddd243784dcffdd4f991cfe87c24c2a5ff3278881455'}
];
await mkdir('.cache', {recursive:true});
for (const archive of archives) {
  let bytes;
  try { bytes = await readFile('.cache/'+archive.name); } catch {
    const response = await fetch(archive.url);
    if (!response.ok) throw new Error(`Download failed: ${archive.name} (${response.status})`);
    bytes = Buffer.from(await response.arrayBuffer());
  }
  if (createHash('sha256').update(bytes).digest('hex') !== archive.sha) throw new Error('Checksum mismatch: '+archive.name);
  await writeFile('.cache/'+archive.name, bytes);
  archive.zip = new AdmZip(bytes);
}
// Only remove generated output inside this checkout; all site-owned files live elsewhere.
await rm('wp', {recursive:true, force:true});
await mkdir('wp', {recursive:true});
for (const entry of archives[0].zip.getEntries()) {
  if (entry.isDirectory || !entry.entryName.startsWith('wordpress/')) continue;
  const path = 'wp/'+entry.entryName.slice('wordpress/'.length);
  if (path.includes('../')) throw new Error('Unsafe archive path');
  await mkdir(path.slice(0,path.lastIndexOf('/')), {recursive:true});
  await writeFile(path, entry.getData());
}
archives[1].zip.extractAllTo('wp/wp-content/plugins', true);
for (const name of await readdir('wp/wp-content/themes')) {
  if (name.startsWith('twenty')) await rm('wp/wp-content/themes/'+name, {recursive:true, force:true});
}
await rm('wp/wp-content/plugins/akismet', {recursive:true, force:true});
await rm('wp/wp-content/plugins/hello.php', {force:true});
await cp('theme', 'wp/wp-content/themes/petfriend', {recursive:true});
await cp('mu-plugins', 'wp/wp-content/mu-plugins', {recursive:true});
await cp('fixtures', 'wp/wp-content/mu-plugins/petfriend-fixtures', {recursive:true});
await cp('config/wp-config.php','wp/wp-config.php');
// wpdb has no SSL CA option. Keep the pinned upstream connection logic and add
// only the mysqli CA configuration before it connects, with identity checks on.
const wpdbPath = 'wp/wp-includes/class-wpdb.php';
const wpdb = await readFile(wpdbPath,'utf8');
const mysqliInit = '$this->dbh = mysqli_init();';
if (wpdb.split(mysqliInit).length !== 2) throw new Error('Review wpdb TLS patch for this WordPress version');
await writeFile(wpdbPath,wpdb.replace(mysqliInit,`${mysqliInit}
        if (defined('PF_DB_SSL_CA')) {
            mysqli_ssl_set($this->dbh, null, null, PF_DB_SSL_CA, null, null);
            mysqli_options($this->dbh, MYSQLI_OPT_SSL_VERIFY_SERVER_CERT, true);
        }`));
// Publish only inert WordPress assets under a neutral static prefix. Vercel's
// default probe mitigation challenges common /wp-includes and /wp-admin asset paths.
await rm('public/pf-static', {recursive:true, force:true});
async function publishStatic(directory) {
  for (const item of await readdir(directory, {withFileTypes:true})) {
    const source = path.join(directory,item.name);
    if (item.isDirectory()) await publishStatic(source);
    else if (/\.(?:css|js|svg|png|gif|jpe?g|webp|avif|woff2?|ico|otf|ttf)$/i.test(item.name)) {
      const target = path.join('public/pf-static',path.relative('wp',source));
      await mkdir(path.dirname(target),{recursive:true});
      await cp(source,target);
    }
  }
}
for (const directory of ['wp/wp-includes','wp/wp-admin','wp/wp-content/themes','wp/wp-content/plugins']) await publishStatic(directory);
await access('wp/wp-content/plugins/woocommerce/woocommerce.php');
console.log('Prepared WordPress 7.2 + WooCommerce 11.3.2 + Petfriend theme.');
