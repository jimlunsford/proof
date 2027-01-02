/** Real WordPress + TSF HTTP regression. No existing site or database is accepted. */
import assert from 'node:assert/strict';
import { createHash } from 'node:crypto';
import { execFileSync } from 'node:child_process';
import { existsSync, mkdirSync, mkdtempSync, readFileSync, rmSync, writeFileSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { dirname, join, resolve } from 'node:path';
import { createServer } from 'node:http';
import { fileURLToPath } from 'node:url';
import { createNodeFsMountHandler, loadNodeRuntime } from '@php-wasm/node';
import { bootWordPressAndRequestHandler } from '@wp-playground/wordpress';
import { installPlugin } from '@wp-playground/blueprints';

const here = dirname(fileURLToPath(import.meta.url));
const theme = resolve(here, '../..');
const temp = mkdtempSync(join(tmpdir(), 'proof-seo-'));
const evidence = process.env.PROOF_TEST_RESULTS ? resolve(process.env.PROOF_TEST_RESULTS) : join(temp, 'results');
mkdirSync(evidence, { recursive: true });
const historicalCommit = 'ba684c6cd37d30c2292a88916f48c3ca519f19fe';
// 2.8.0: Proof 2.7.0, the live release. With no new setting saved, the
// candidate must render every page it is compared on exactly as Proof 2.7.0
// does with the copy JimLunsford.com shows saved for each setting whose
// default 2.8.0 changes (fixtures.php saves it for the release only, where
// the candidate has saved nothing). With Build Activity on, Projects page one
// may add only the Build Activity section and its script (see
// withoutBuildActivity() below). Before 2.8.0 the release was 2.6.0 (6b4f2a3),
// less its default Open to Work section and with AI & Tech first in Browse
// All Writing; before 2.7.0 it was 2.5.2 (634b072), reworded to 2.6.0's copy;
// before 2.6.0 it was 2.5.1 (12cdf14), less the category labels on its tag
// archives' cards; before 2.5.2 it was 2.5.0 (708b1c4), relabeled to 2.5.1's
// labels; and before 2.5.1 it was 2.4.0 (5fb7cb5).
const releasedCommit = '1282ca959f837e1778e496905e375aa1c667c776';
const releasedTheme = 'proof-2-7-0';
const releasedVersion = '2.7.0';
const candidateVersion = '2.9.4';
// The category label template-parts/archive/post-feed.php prints first in a
// feed card, with the line break and the tab its conditional adds before the
// blank line above the title, as Proof 2.5.1 prints it on every archive.php
// page. tests/archive-feed-labels.php checks the same pattern offline.
const feedLabel = /\t\t<p class="proof-kicker proof-kicker-linked proof-item-label">([^<]*)<\/p>\n\t(?=\n\t<h3 class="proof-feed-title proof-item-title">)/g;
const feedLabels = html => [...html.matchAll(feedLabel)].map(([, name]) => name);
const feedCards = html => [...html.matchAll(/<article id="post-\d+" class="[^"]*\bproof-feed-item\b[^"]*">[\s\S]*?<\/article>/g)].map(([card]) => card);
// WordPress gives a tag archive's body the "tag" class.
const isTagArchive = html => (html.match(/<body\b[^>]*\bclass="([^"]*)"/)?.[1] ?? '').split(/\s+/).includes('tag');
// 2.5.2: a tag archive's cards without their category labels; any other page
// is left as it is. Each label removed is added to removed, in page order.
function unlabel(html, removed) {
  if (!isTagArchive(html)) return html;
  return html.replace(feedLabel, (match, name) => { removed?.push(name); return ''; });
}
// 2.8.0: Build Activity, as template-parts/projects/build-activity.php prints
// it, from its first tag to the line break after its last, and the script it
// enqueues, as WordPress prints it in the footer, with its line break. Proof
// 2.7.0 has neither. Each part cut from a candidate page is added to cut, so
// with the block off a page is left as it is.
const buildActivitySection = /<section class="proof-build-activity proof-block" aria-labelledby="proof-build-activity-heading">\n[\s\S]*?\n<\/section>\n/g;
// WordPress has printed a script's id before its src and after it, so either order.
const buildActivityScript = /<script (?:id="proof-build-activity-js" src="[^"]*\/themes\/proof\/assets\/js\/build-activity\.js\?ver=[^"]*"|src="[^"]*\/themes\/proof\/assets\/js\/build-activity\.js\?ver=[^"]*" id="proof-build-activity-js")><\/script>\n/g;
function withoutBuildActivity(html, cut) {
  return html.replace(buildActivitySection, () => { cut?.push('Build Activity'); return ''; })
    .replace(buildActivityScript, () => { cut?.push('Build Activity script'); return ''; });
}
// 2.9.1: the About page moved to /about/. Proof 2.7.0 links its old address,
// so in its page each link to exactly that address on this site is read as a
// link to the new one. Only a whole href is read that way, never the address
// in text, another attribute or a longer path. Each one is added to moved.
// Every page compared has one, in the primary menu the theme prints when no
// menu is assigned. These pages have a second: the homepage's Start Here, The
// Work's Start Here card, a post's author block, and the recovery routes.
const twoAboutLinks = ['home-release', 'the-work-release', 'the-work-lead', 'article-release', 'series-post-release', 'paged-post-release', 'not-found-release', 'search-no-results-release'];
function moveAbout(html, origin, moved) {
  return html.replaceAll(`href="${origin}/about-jim-lunsford-discipline/"`, () => { moved?.push('About address'); return `href="${origin}/about/"`; });
}
// 2.9.2: the section template-parts/site/open-to-work.php prints has a See
// Services button where Proof 2.7.0 has one to the résumé, and the résumé
// loses two parts. In 2.7.0's page only that exact link is read as the new
// one, and only those two parts are taken out: each is found by its class and
// removed only where its bytes, less the site's address, have the SHA-256 hash
// below, so any other text stays and fails the comparison. Each change is
// added to applied, in the order below.
const servicesButton = '<a class="proof-button proof-button-primary" href="https://phoenix233.com/services.html" rel="noopener noreferrer">See Services</a>';
const resumeParts = [
  ['Résumé header line', /\t{4}<p class="proof-resume-availability">[^<]*<\/p>\n/g, 'd29d6f9d57432df07c34cd66423dca845d3e391325879421dae3945756ccfbf6'],
  ['Résumé closing section', /\n\t{3}<section class="proof-resume-closing proof-block"[^>]*>\n[\s\S]*?\n\t{3}<\/section>\n/g, '6c393eacd0e589ed12e3ad53a28483048b2e3658744f9bff2d6c2f62122b18bd'],
];
// 2.9.3: Projects no longer prints that section. From Proof 2.7.0's page the
// section is taken out only where it is, byte for byte, what 2.7.0's template
// prints on Projects for the copy 'services-saved' saves. It is read before the
// button is, so the bytes are 2.7.0's own.
const projectsSection = origin => '<section class="proof-project-open-to-work proof-block" aria-labelledby="proof-project-open-to-work-heading">\n\t<div class="proof-section-heading">\n'
  + '\t\t<h2 id="proof-project-open-to-work-heading">Fixture Section Heading</h2>\n\t\t<p>First saved paragraph.</p>\n\t\t<p>Second saved paragraph.</p>\n\t</div>\n\t<div class="proof-identity-actions">\n'
  + `\t\t<a class="proof-button proof-button-primary" href="${origin}/resume/">View Résumé</a>\n\t\t<a href="${origin}/work-with-jim/">Work With Jim</a>\n\t\t<a href="${origin}/contact-jim-lunsford/">Contact</a>\n\t</div>\n</section>\n`;
// 2.9.4: the résumé's Free Country entry has a new description. In Proof
// 2.7.0's page the first two sentences of the old one are read as the new
// one's, only where they open that entry's paragraph. Its later sentences are
// the same in both.
const freeCountryEntry = [
  '<h3>Free Country</h3>', 'A free-to-play browser game for phones, set in an invaded Columbus, Indiana. I planned it in a design document',
  'A free browser game about war and survival, told in text and pictures. They invaded the country. Take it back, town by town, starting in Columbus, Indiana. In development. I planned it in a design document',
];
function applyServices(html, origin, applied) {
  html = html.replaceAll(projectsSection(origin), () => { applied?.push('Projects section'); return ''; });
  html = html.replaceAll(`<a class="proof-button proof-button-primary" href="${origin}/resume/">View Résumé</a>`, () => { applied?.push('Services button'); return servicesButton; });
  for (const [name, pattern, hash] of resumeParts) {
    html = html.replace(pattern, part => {
      if (createHash('sha256').update(part.replaceAll(`href="${origin}/`, 'href="/')).digest('hex') !== hash) return part;
      applied?.push(name);
      return '';
    });
  }
  const [heading, before, after] = freeCountryEntry, at = html.indexOf(before);
  if (at !== -1 && /^<\/h3>\s*<p>$/.test(html.slice(html.lastIndexOf(heading, at) + heading.length - '</h3>'.length, at))) {
    applied?.push('Résumé Free Country entry');
    html = html.slice(0, at) + after + html.slice(at + before.length);
  }
  return html;
}
// What applyServices() must change on each page compared, by state and page;
// on every other page, nothing.
const servicesChanges = {
  'four-cards: resume-release': ['Résumé header line', 'Résumé closing section', 'Résumé Free Country entry'],
  'services-saved: home-release': ['Services button'],
  'services-saved: projects-release': ['Projects section'],
  'build-activity-services-saved: home-release': ['Services button'],
  'build-activity-services-saved: projects-release': ['Projects section'],
};
// Both stacks are byte-for-byte pinned; 'current' matches live WordPress/TSF
// versions as checked on November 16, 2026. 'legacy' preserves prior evidence.
const stacks = {
  current: {
    wp: '7.1.4', wpSha: 'a147146c159362778ecbbbfb07bb20ddf4e85b130f971c824e656a8f938c5f87',
    tsf: '5.2.1', tsfSha: '9e18a34a4437ddf7ec5a6e1dea6d1e59408db6e59944b8fc672250b80fdbd3fa',
  },
  legacy: {
    wp: '7.1.3', wpSha: 'eb58a90ed55147f90f7bd55d0d3334960a69b7e8a4cc142c8ddfea8965218227',
    tsf: '5.2.0', tsfSha: '36292cd74e727453441670ec153b93c20392dbb2443789683d8bca863f89fb4f',
  },
};
const stackName = process.env.PROOF_TEST_STACK || 'current';
assert.ok(Object.hasOwn(stacks, stackName), 'PROOF_TEST_STACK must be current or legacy');
const stack = stacks[stackName];
const wordpressZip = `wordpress-${stack.wp}.zip`;
const plugins = [
  [`autodescription.${stack.tsf}.zip`, stack.tsfSha],
  ['redirection.5.10.1.zip', 'f68a4be447ecba00c64e8a39d7517807ed49cc18e77b7a364c20cb31848235b7'],
];
let assertions = 0;
let status = 'FAIL';
const ledger = [];
function check(condition, message) {
  assert.ok(condition, message);
  assertions++;
}
function same(actual, expected, message) {
  assert.deepEqual(actual, expected, message);
  assertions++;
}

// Parse only the ordinary HTML tag/attribute forms emitted by WP and TSF.
// Metadata values are read from actual HTTP HTML, never supplied by fixture arrays.
function attrs(tag) {
  return Object.fromEntries([...tag.matchAll(/([\w:-]+)\s*=\s*(?:"([^"]*)"|'([^']*)')/g)]
    .map(([, key, double, single]) => [key.toLowerCase(), (double ?? single).replaceAll('&amp;', '&').replaceAll('&#038;', '&')]));
}
function parse(html) {
  const links = [...html.matchAll(/<link\b[^>]*>/gi)].map(([tag]) => attrs(tag));
  const metas = [...html.matchAll(/<meta\b[^>]*>/gi)].map(([tag]) => attrs(tag));
  const graphs = [...html.matchAll(/<script\b([^>]*)>([\s\S]*?)<\/script>/gi)]
    .filter(([, attributes]) => attrs(attributes).type === 'application/ld+json')
    .flatMap(([, , json]) => { const parsed = JSON.parse(json); return parsed['@graph'] ?? [parsed]; });
  return {
    titles: [...html.matchAll(/<title>([^<]*)<\/title>/gi)].map(match => match[1]),
    canonical: links.filter(tag => tag.rel === 'canonical').map(tag => tag.href),
    og: metas.filter(tag => tag.property === 'og:url').map(tag => tag.content),
    robots: metas.filter(tag => tag.name === 'robots').flatMap(tag => tag.content.toLowerCase().split(/\s*,\s*/)).sort(),
    graph: graphs,
    ids: [...html.matchAll(/<article\b[^>]*\bid=["']post-(\d+)["']/g)].map(([, id]) => Number(id)),
  };
}
async function request(server, path, label) {
  const url = new URL(path, server.serverUrl).href;
  check(['127.0.0.1', 'localhost'].includes(new URL(url).hostname), 'HTTP tests stay on loopback');
  const response = await fetch(url, { redirect: 'manual' });
  const html = await response.text();
  const result = { path, url, status: response.status, location: response.headers.get('location'), ...parse(html) };
  writeFileSync(join(evidence, `${label}.html`), html);
  ledger.push({ label, ...result });
  return result;
}
function valid(result, expectedIds, type = 'CollectionPage') {
  same(result.status, 200, `${result.path}: HTTP 200`);
  same(result.location, null, `${result.path}: no redirect`);
  same(result.canonical, [result.url], `${result.path}: exactly one self canonical`);
  same(result.og, [result.url], `${result.path}: exactly one self Open Graph URL`);
  check(result.robots.length > 0 && !result.robots.includes('noindex'), `${result.path}: indexable robots`);
  same(result.ids, expectedIds, `${result.path}: exact ordered article membership`);
  same(new Set(result.ids).size, result.ids.length, `${result.path}: no duplicate articles`);
  const pages = result.graph.filter(entity => [].concat(entity['@type'] ?? []).includes(type));
  same(pages.length, 1, `${result.path}: one ${type} entity`);
  same(pages[0]['@id'], result.url, `${result.path}: schema identity`);
  same(pages[0].url, result.url, `${result.path}: schema URL`);
  const site = result.graph.find(entity => [].concat(entity['@type'] ?? []).includes('WebSite'));
  check(site?.['@id'] && site.url === new URL('/', result.url).href, `${result.path}: unchanged WebSite identity`);
  same(pages[0].isPartOf?.['@id'], site['@id'], `${result.path}: schema reference resolves to WebSite`);
  if (type === 'WebPage') {
    same(pages[0].potentialAction?.['@type'], 'ReadAction', `${result.path}: schema ReadAction`);
    same(pages[0].potentialAction?.target, result.url, `${result.path}: ReadAction target`);
  }
}
function missing(result, requireNoindex = false) {
  same(result.status, 404, `${result.path}: genuine HTTP 404`);
  same(result.location, null, `${result.path}: no guessed redirect`);
  same(result.canonical, [], `${result.path}: no canonical`);
  same(result.og, [], `${result.path}: no Open Graph URL`);
  same(result.ids, [], `${result.path}: no article membership`);
  check(result.robots.length > 0, `${result.path}: actual robots captured`);
  if (requireNoindex) check(result.robots.includes('noindex'), `${result.path}: noindex`);
  const pages = result.graph.filter(entity => [].concat(entity['@type'] ?? []).some(type => ['WebPage', 'CollectionPage'].includes(type)));
  check(pages.length > 0 && pages.every(entity => !entity['@id'] && !entity.url), `${result.path}: no nonexistent schema page identity`);
}
async function fixture(server, action, args = []) {
  const response = await server.playground.run({ code: `<?php define('PROOF_SEO_FIXTURE_RUNNER', true); require '/wordpress/wp-load.php'; require '/proof-tests/fixtures.php'; echo json_encode(${action}(${args.join(',')}));` });
  check(response.exitCode === 0, `${action}: PHP completed successfully`);
  return JSON.parse(response.text);
}
async function start(themePath, otherThemes = {}) {
  let handler;
  const http = createServer(async (request, response) => {
    try {
      const result = await handler.request({ url: request.url, method: request.method, headers: request.headers });
      response.writeHead(result.httpStatusCode, result.headers);
      response.end(Buffer.from(result.bytes));
    } catch (error) { response.writeHead(500); response.end(String(error)); }
  });
  await new Promise(resolve => http.listen(0, '127.0.0.1', resolve));
  const serverUrl = `http://127.0.0.1:${http.address().port}`;
  try {
    // The CLI hardcodes the CLI SAPI even for HTTP, which correctly makes
    // Redirection skip redirects. The supported boot API supplies a web SAPI.
    handler = await bootWordPressAndRequestHandler({
      siteUrl: serverUrl, sapiName: 'cgi-fcgi', phpVersion: '8.3', maxPhpInstances: 1,
      createPhpRuntime: () => loadNodeRuntime('8.3', { emscriptenOptions: { processId: process.pid } }), cookieStore: false,
      wordPressZip: new File([readFileSync(join(temp, wordpressZip))], 'wordpress.zip'),
      sqliteIntegrationPluginZip: new File([readFileSync(new URL('sqlite-database-integration.zip', import.meta.resolve('@wp-playground/cli')))], 'sqlite.zip'),
      constants: { WP_ENVIRONMENT_TYPE: 'local', PROOF_DISPOSABLE_TEST_SITE: true, PROOF_TEST_STACK: stackName, DISABLE_WP_CRON: true },
      hooks: { beforeDatabaseSetup: async php => {
        php.mkdir('/wordpress/wp-content/themes/proof');
        await php.mount('/wordpress/wp-content/themes/proof', createNodeFsMountHandler(themePath));
        for (const [slug, path] of Object.entries(otherThemes)) {
          php.mkdir(`/wordpress/wp-content/themes/${slug}`);
          await php.mount(`/wordpress/wp-content/themes/${slug}`, createNodeFsMountHandler(path));
        }
        php.mkdir('/proof-tests');
        await php.mount('/proof-tests', createNodeFsMountHandler(here));
      } },
    });
    const php = await handler.getPrimaryPhp();
    const initialized = await php.run({ code: `<?php require '/wordpress/wp-load.php'; foreach (get_posts(['post_type'=>'any','post_status'=>array_keys(get_post_stati()),'numberposts'=>-1]) as $post) { if (!in_array($post->post_name, ['hello-world','sample-page','privacy-policy'], true)) { throw new RuntimeException('Unexpected pre-existing content'); } wp_delete_post($post->ID,true); } switch_theme('proof');` });
    assert.equal(initialized.exitCode, 0, 'Disposable site initialization');
    for (const [name] of plugins) await installPlugin(php, { pluginData: new File([readFileSync(join(temp, name))], name), options: { activate: true } });
    return { playground: php, serverUrl, async [Symbol.asyncDispose]() {
      await new Promise(resolve => http.close(resolve));
      await handler[Symbol.asyncDispose]();
    } };
  } catch (error) {
    await new Promise(resolve => http.close(resolve));
    if (handler) await handler[Symbol.asyncDispose]();
    throw error;
  }
}

try {
  const wpCache = process.env.PROOF_TEST_WORDPRESS_ZIP;
  const wpResponse = wpCache ? null : await fetch(`https://wordpress.org/${wordpressZip}`);
  if (wpResponse) assert.equal(wpResponse.status, 200, 'Download pinned WordPress');
  const wpBytes = wpCache ? readFileSync(wpCache) : Buffer.from(await wpResponse.arrayBuffer());
  assert.equal(createHash('sha256').update(wpBytes).digest('hex'), stack.wpSha, 'Pinned WordPress checksum');
  writeFileSync(join(temp, wordpressZip), wpBytes);
  for (const [name, digest] of plugins) {
    const cached = process.env.PROOF_TEST_PLUGIN_CACHE && join(process.env.PROOF_TEST_PLUGIN_CACHE, name);
    let bytes;
    if (cached && existsSync(cached)) bytes = readFileSync(cached);
    else {
      const response = await fetch(`https://downloads.wordpress.org/plugin/${name}`);
      assert.equal(response.status, 200, `Download pinned plugin ${name}`);
      bytes = Buffer.from(await response.arrayBuffer());
    }
    assert.equal(createHash('sha256').update(bytes).digest('hex'), digest, `Pinned plugin checksum ${name}`);
    writeFileSync(join(temp, name), bytes);
  }
  // 2.5.0: the previous release from its commit (since 2.8.0 Proof 2.7.0), in
  // a temporary checkout installed beside the candidate, never a change to
  // the candidate.
  const released = join(temp, releasedTheme);
  mkdirSync(released);
  execFileSync('tar', ['-x', '-C', released], { input: execFileSync('git', ['archive', releasedCommit], { cwd: theme, maxBuffer: 256 * 1024 * 1024 }) });
  const server = await start(theme, { [releasedTheme]: released });
  try {
    let data = await fixture(server, 'proof_seo_fixture_seed');
    const runtime = await server.playground.run({ code: `<?php require '/wordpress/wp-load.php'; echo json_encode(['wordpress'=>$wp_version,'php'=>PHP_VERSION,'sapi'=>PHP_SAPI,'tsf'=>THE_SEO_FRAMEWORK_VERSION,'redirection'=>REDIRECTION_VERSION,'database'=>'SQLite via WordPress Playground']);` });
    console.log(`TEST_STACK: ${stackName}; RUNTIME: ${runtime.text}`);
    ledger.push({ runtime: JSON.parse(runtime.text) });
    const law = '/category/law-enforcement-corrections/';
    const sole = await request(server, law, 'law-sole');
    valid(sole, [data.feature]);
    const soleHtml = readFileSync(join(evidence, 'law-sole.html'), 'utf8');
    check(soleHtml.includes('Featured Stories') && !soleHtml.includes('Recent Stories'), 'Sole feature has no duplicate recent section');
    missing(await request(server, `${law}page/2/`, 'law-sole-page2'), true);
    valid(await request(server, '/category/notes/', 'notes-before'), data.notes);

    // 2.0.23. The extra pages are not posts, so later archive membership is unaffected.
    data = await fixture(server, 'proof_seo_fixture_add_pages');
    const savedHtml = label => readFileSync(join(evidence, `${label}.html`), 'utf8');
    // Since 2.5.0 each route rendered by the candidate, then by the previous
    // release from the same database, must be the same bytes, but for what the
    // candidate changes on purpose. Since 2.8.0 the release is Proof 2.7.0,
    // with the live site's copy saved for each default 2.8.0 changes, and only
    // Build Activity is cut from the candidate's pages (see
    // withoutBuildActivity() above). Only Proof 2.7.0's theme folder and
    // version, in its asset URLs and body class, are read as the candidate's.
    // Two things that differ on their own are set aside in both: The SEO
    // Framework's timing comment, new on every request, and the file time
    // after the theme version in asset URLs (functions.php adds it; Proof
    // 2.7.0's files carry their commit's time). The release's pages must have
    // no Build Activity to cut, and the candidate's tag archives no category
    // label: unlabeling them changes nothing.
    const untimed = html => html.replace(/(<!-- \/ The SEO Framework by [^|]*\| )[0-9.]+ms meta \| [0-9.]+ms boot -->/g, '$1…ms meta | …ms boot -->')
      .replace(/(\/themes\/proof\/[^"'\s]*?ver=[0-9.]+)-[0-9]+(?=["'&\s])/g, '$1-…');
    const releaseVersion = new RegExp(`(\\/themes\\/proof\\/[^"'\\s]*?ver=)${releasedVersion.replaceAll('.', '\\.')}\\b`, 'g');
    const asCandidate = html => untimed(html.replaceAll(`/themes/${releasedTheme}/`, '/themes/proof/').replaceAll(`wp-theme-${releasedTheme}`, 'wp-theme-proof')
      .replace(releaseVersion, (match, url) => `${url}${candidateVersion}`));
    // Everything cut from the candidate's pages, by state and page.
    const changed = {};
    const matchesRelease = async (state, routes) => {
      const cut = {};
      for (const [route, label, status = 200] of routes) same((await request(server, route, `${label}-${state}`)).status, status, `${state}, candidate: ${route} HTTP ${status}`);
      same(await fixture(server, 'proof_seo_fixture_use_theme', [`'${releasedTheme}'`]), { stylesheet: releasedTheme, version: releasedVersion }, `${state}: Proof ${releasedVersion} active, with the same settings and the live site's copy for 2.8.0's new defaults`);
      for (const [route, label, status = 200] of routes) same((await request(server, route, `${label}-${state}-${releasedVersion}`)).status, status, `${state}, Proof ${releasedVersion}: ${route} HTTP ${status}`);
      same(await fixture(server, 'proof_seo_fixture_use_theme', [`'proof'`]), { stylesheet: 'proof', version: candidateVersion }, `${state}: the candidate active again`);
      for (const [route, label] of routes) {
        cut[label] = [];
        const page = untimed(savedHtml(`${label}-${state}`)), candidate = withoutBuildActivity(page, cut[label]), release = savedHtml(`${label}-${state}-${releasedVersion}`), moved = [], applied = [], origin = new URL(server.serverUrl).origin, expected = applyServices(moveAbout(asCandidate(release), origin, moved), origin, applied);
        let at = 0;
        while (at < candidate.length && candidate[at] === expected[at]) at++;
        check(release.includes(`/themes/${releasedTheme}/`) && !page.includes(releasedTheme), `${state}: ${route} came from each theme in turn`);
        check(candidate === expected, `${state}: ${route} is Proof ${releasedVersion}'s page byte for byte, but for the theme folder, version, times, About's address, 2.9.2's, 2.9.3's and 2.9.4's changes and Build Activity${candidate === expected ? '' : ` (first difference at ${at}: ${JSON.stringify(candidate.slice(Math.max(0, at - 60), at + 60))} against ${JSON.stringify(expected.slice(Math.max(0, at - 60), at + 60))})`}`);
        same(moved.length, twoAboutLinks.includes(label) ? 2 : 1, `${state}: ${route}: Proof ${releasedVersion} links About's old address exactly where expected`);
        check(!page.includes('about-jim-lunsford-discipline'), `${state}: ${route}: the candidate prints About's old address nowhere`);
        same(applied, servicesChanges[`${state}: ${label}`] ?? [], `${state}: ${route}: 2.9.2's, 2.9.3's and 2.9.4's changes to Proof ${releasedVersion}'s page, exactly where expected`);
        check(applyServices(page, origin) === page && !page.includes('proof-resume-availability') && !page.includes('proof-resume-closing') && !page.includes('proof-project-open-to-work'), `${state}: ${route}: the candidate prints neither the old button, nor either résumé part, nor the section Projects had`);
        check(withoutBuildActivity(release) === release, `${state}: ${route}: Proof ${releasedVersion} prints no Build Activity`);
        check(isTagArchive(page) === isTagArchive(release), `${state}: ${route} is ${isTagArchive(release) ? '' : 'not '}a tag archive with either theme`);
        check(unlabel(page) === page && (!isTagArchive(page) || feedLabels(page).length === 0), `${state}: ${route} prints no category label on a tag archive's cards`);
      }
      Object.entries(cut).filter(([, names]) => names.length).forEach(([label, names]) => { changed[`${state}: ${label}`] = names; });
      console.log(`PASS: ${state}: ${routes.map(([route]) => route).join(', ')} identical to Proof ${releasedVersion} (${releasedCommit.slice(0, 7)}), but for About's address, 2.9.2's, 2.9.3's and 2.9.4's changes and 2.8.0's: ${Object.entries(cut).filter(([, names]) => names.length).map(([label, names]) => `${label} (${names.join(', ')})`).join('; ') || 'none'}.`);
      return cut;
    };
    const nothingApplied = routes => Object.fromEntries(routes.map(([, label]) => [label, []]));
    const site = route => new URL(route, server.serverUrl).href;
    // 2.5.1: before any card is saved the homepage shows the default hero
    // button, Visit the Microblog, and The Work its default problem routes.
    // 2.5.2: none of these pages is a tag archive, and the Notes category
    // archive's cards have no label, as a category archive's never have.
    // 2.6.0: the homepage, Projects and the post took 2.6.0's copy, and the
    // homepage its YouTube link. 2.7.0: the homepage and Projects lost the
    // default Open to Work section. Since 2.8.0 every page is Proof 2.7.0's
    // with the live site's copy, byte for byte.
    const seededRoutes = [['/', 'home-release'], ['/projects/', 'projects-release'], ['/the-work/', 'the-work-release'], ['/unrelated-note/', 'article-release'], ['/category/notes/', 'notes-category-release']];
    same(await matchesRelease('seeded', seededRoutes), nothingApplied(seededRoutes),
      'seeded: nothing differs from Proof 2.7.0 with the live site\'s copy');
    // 2.7.0: that copy is the candidate's, with nothing saved: the hero's one
    // paragraph and no identity line, The Work's four Start Here cards in the
    // live order, and the footer's note on every page.
    const seededHome = savedHtml('home-release-seeded'), seededWork = savedHtml('the-work-release-seeded');
    check(!seededHome.includes('<p class="proof-identity-line">') && seededHome.includes('<p class="proof-identity-bio">I build and maintain web applications, browser games, and publishing software, using AI workflows I built for coding and publishing. I write about AI and technology, and I\'ve published books on discipline and recovery. I build on my own time because I love the work. If something I\'ve built or written helps you, it did its job.</p>'),
      'seeded: the homepage hero has no identity line, and its short bio is the whole hero paragraph');
    same([...seededWork.matchAll(/<article class="proof-start-card proof-item proof-item--card proof-item--destination">\s*<h3 class="proof-item-title"><a class="proof-item-link" href="([^"]*)">([^<]*)<\/a><\/h3>/g)].map(([, href, title]) => [title, href]),
      [['How I Actually Build Software With AI', site('/')], ['Core Frameworks', site('/core-frameworks/')], ['Start Here: Raise Your Standards', site('/')], ['About Jim Lunsford', site('/about/')]],
      'seeded: The Work\'s Start Here cards, in the live order; a post this site lacks links the homepage');
    check(seededRoutes.every(([, label]) => savedHtml(`${label}-seeded`).includes('<p class="proof-footer-note">This site holds my writing on AI and technology, a back catalog on discipline and recovery, and the projects I build. It is personal and educational, not medical or clinical care.</p>')),
      'seeded: every page\'s footer note is the live site\'s');
    // 2.8.0: with nothing saved, the homepage's Start Here is the live site's
    // three since December 18, 2026, with their live text: Why I Build This
    // Way, which links the home page on a site without that post, Core
    // Frameworks and About Jim Lunsford. Every other slot has no default
    // address, so it stays hidden. Projects' Start Here button links the same
    // post, so the home page here, and its Bonumark Stream card has the live
    // card's description.
    const destinations = html => [...(html.match(/<section class="proof-identity-section proof-identity-destinations"[\s\S]*?<\/section>/)?.[0] ?? '')
      .matchAll(/<h3 class="proof-identity-destination-title proof-item-title"><a class="proof-identity-destination-link proof-item-link" href="([^"]*)">([^<]*)<\/a><\/h3>\s*(?:<p class="proof-identity-destination-description proof-item-description">([^<]*)<\/p>)?/g)]
      .map(([, href, title, description]) => [title, href, description ?? '']);
    same(destinations(seededHome), [
      ['Why I Build This Way', site('/'), 'Why I build web apps, browser games, and publishing software, and the reason behind each project.'],
      ['Core Frameworks', site('/core-frameworks/'), 'The PERIOD Code, How to Rebuild Yourself, The Discipline Loop, and Pure Execution Mode, four systems for values, rebuilding, reinforcement, and execution.'],
      ['About Jim Lunsford', site('/about/'), 'The longer version of who I am, what shaped me, and why this work exists.'],
    ], 'seeded: the homepage\'s Start Here is the live site\'s three, in order, and no other slot shows');
    same(savedHtml('projects-release-seeded').match(/<header class="proof-projects-header proof-archive-header proof-block">[\s\S]*?<p class="proof-link-row">\s*<a href="([^"]*)">Start Here<\/a>/)?.[1], site('/'),
      'seeded: Projects\' Start Here button links Why I Build This Way, so the home page on a site without that post');
    const seededCards = [...savedHtml('projects-release-seeded').matchAll(/<article class="proof-project-card proof-item proof-item--card proof-item--links">\s*<h3 class="proof-item-title">([^<]*)<\/h3>\s*<div class="proof-project-card-description proof-item-description">\s*<p>([^<]*)<\/p>/g)].map(([, title, description]) => [title, description]);
    // The hidden Bonumark card, which the fixture shows, has the same text
    // since 2.8.0, so no default holds retired wording.
    const bonumarkStream = 'A microblog and short-form publishing platform for people who want their posts, photos, and notes on a site they control, not trapped inside social networks.';
    same(seededCards.filter(([title]) => title.startsWith('Bonumark')), [['Bonumark Stream', bonumarkStream], ['Bonumark', bonumarkStream]],
      'seeded: the Bonumark Stream card\'s default description is the live card\'s, and the hidden Bonumark card, shown here, has the same');
    check(seededRoutes.every(([, label]) => !/publishing systems?\b/i.test(savedHtml(`${label}-seeded`))), 'seeded: no page says "publishing system"');
    check(feedCards(savedHtml('notes-category-release-seeded')).length > 0 && feedLabels(savedHtml('notes-category-release-seeded')).length === 0 && !savedHtml('notes-category-release-seeded').includes('proof-item-label'), 'seeded: the Notes category archive lists its posts without a category label, as before');
    // The Work's Recent Published Work list (newest non-Projects posts) is not paginated.
    for (const [route, label] of [['/the-work/', 'the-work'], ['/work-template-fixture/', 'work-template']]) {
      valid(await request(server, route, label), [...data.notes, data.feature], 'WebPage');
      check(savedHtml(label).includes('>Recent Published Work</h2>'), `${label}: The Work template`);
      for (const number of [2, 3, 99]) missing(await request(server, `${route}page/${number}/`, `${label}-page-${number}`));
    }

    const article = await request(server, '/unrelated-note/', 'article');
    same(article.status, 200, 'Article: HTTP 200');
    const contact = await request(server, '/contact-jim-lunsford/', 'contact');
    same(contact.status, 200, 'Contact: HTTP 200');
    const home = await request(server, '/', 'home');
    same(home.status, 200, 'Homepage: HTTP 200');

    // 2.3.0: the renamed template parts resolve, and each page prints exactly
    // what its part renders on its own in the same state.
    const parts = await fixture(server, 'proof_seo_fixture_renamed_parts');
    same(Object.values(parts.located), [`${parts.theme}/template-parts/home/latest-writing.php`, `${parts.theme}/template-parts/work/recent-published.php`, ''], 'Renamed parts: both resolve in the theme, and latest-work.php is gone');
    check(parts.latest_writing.includes('<h2 id="proof-identity-latest-work-title">Latest Writing</h2>') && savedHtml('home').includes(parts.latest_writing.trim()), 'Homepage: Latest Writing is template-parts/home/latest-writing.php, byte for byte');
    check(parts.recent_published.includes('<h2>Recent Published Work</h2>') && savedHtml('the-work').includes(parts.recent_published.trim()) && savedHtml('work-template').includes(parts.recent_published.trim()), 'The Work: Recent Published Work is template-parts/work/recent-published.php, byte for byte');

    // Contact form styles key on a body class chosen by the Contact address, not a page ID.
    const bodyClasses = label => (savedHtml(label).match(/<body\b[^>]*\bclass="([^"]*)"/)?.[1] ?? '').split(/\s+/);
    check(bodyClasses('contact').includes('proof-contact-page-body'), 'Contact: form-style body class');
    for (const label of ['home', 'article', 'the-work', 'work-template', 'law-sole', 'notes-before']) {
      check(!bodyClasses(label).includes('proof-contact-page-body'), `${label}: no Contact form-style body class`);
    }

    // The identity hub's critical CSS is printed on the homepage only.
    const critical = '.proof-identity-home{width:min(';
    const inlineCss = label => savedHtml(label).match(/<style\b[^>]*\bid=["']proof-theme-inline-css["'][^>]*>([\s\S]*?)<\/style>/)?.[1] ?? '';
    check(inlineCss('home').includes(critical), 'Homepage: identity hub critical CSS');
    for (const label of ['article', 'contact', 'the-work', 'law-sole', 'notes-before']) {
      check(!savedHtml(label).includes(critical), `${label}: no identity hub critical CSS`);
    }

    // The js-class script is excluded from optimizers; without JavaScript, Search is a plain link.
    for (const label of ['home', 'article']) {
      check(/<script data-no-optimize="1">\s*document\.documentElement\.classList\.add\('js'\);/.test(savedHtml(label)), `${label}: optimizer-excluded js class script`);
    }
    const searchUrl = new URL('/?s=', server.serverUrl).href;
    check(savedHtml('article').includes(`<a class="proof-nav-search-fallback" href="${searchUrl}">Search</a>`), 'Article: no-JavaScript Search link');

    // 2.1.0: the homepage shows the masthead unless proof_identity_hide_front_nav
    // is saved as true, and its latest list is headed "Latest Writing".
    const hasMasthead = label => savedHtml(label).includes('<header id="masthead" class="site-header proof-masthead">');
    check(hasMasthead('home') && !bodyClasses('home').includes('proof-front-header-hidden') && !bodyClasses('home').includes('proof-front-nav-minimal'), 'Homepage: masthead shown by default');
    check(savedHtml('home').includes(`<a class="proof-nav-search-fallback" href="${searchUrl}">Search</a>`), 'Homepage: masthead carries the primary navigation');
    check(savedHtml('home').includes('<h2 id="proof-identity-latest-work-title">Latest Writing</h2>') && !savedHtml('home').includes('>Latest Work</h2>'), 'Homepage: Latest Writing heading keeps its ID');
    for (const [state, hidden] of [['hidden', true], ['shown', false], ['default', false]]) {
      const setting = await fixture(server, 'proof_seo_fixture_front_header', [`'${state}'`]);
      check(setting.registered && setting.default === false, `${state}: Customizer setting proof_identity_hide_front_nav defaults to false`);
      same(setting.saved, state === 'default' ? null : hidden, `${state}: saved setting value`);
      await request(server, '/', `home-header-${state}`);
      same(hasMasthead(`home-header-${state}`), !hidden, `${state}: homepage masthead ${hidden ? 'hidden' : 'shown'}`);
      same(['proof-front-nav-minimal', 'proof-front-header-hidden'].map(name => bodyClasses(`home-header-${state}`).includes(name)), [hidden, hidden], `${state}: header-hidden body classes`);
      check(inlineCss(`home-header-${state}`).includes('.proof-front-header-hidden .proof-identity-home{padding-top:3.75rem;}'), `${state}: hidden-header spacing rule still printed`);
      await request(server, '/unrelated-note/', `article-header-${state}`);
      check(hasMasthead(`article-header-${state}`), `${state}: other pages keep the masthead`);
    }

    // 2.2.0: two equal hero buttons, Build / Write right after the hero, project
    // card links, and Open to Work on the homepage (until 2.9.3 also on
    // Projects page one).
    const buildWrite = await fixture(server, 'proof_seo_fixture_build_write');
    same(buildWrite.status, 'PASS', 'Build / Write: real WordPress settings, links, summaries, selection, rendering and empty states');
    check(buildWrite.checks >= 50, 'Build / Write: exercises the source URL settings, links, summaries, selection, rendering and empty states');
    console.log(`PASS: ${buildWrite.checks} real WordPress Build / Write checks.`);
    // Since 2.4.0 the heading and paragraphs are settings. Since 2.7.0 the
    // theme ships no copy for them: with nothing saved, as here, Open to Work
    // prints nothing. The Open to Work states below save neutral fixture copy.
    const openToWork = (section, heading, id, title, paragraphs) => `<section class="${section}" aria-labelledby="${id}">\n\t<div class="${heading}">\n\t\t<h2 id="${id}">${title}</h2>\n`
      + paragraphs.map(paragraph => `\t\t<p>${paragraph}</p>\n`).join('') + '\t</div>\n\t<div class="proof-identity-actions">\n'
      + `\t\t${servicesButton}\n\t\t<a href="${site('/work-with-jim/')}">Work With Jim</a>\n\t\t<a href="${site('/contact-jim-lunsford/')}">Contact</a>\n\t</div>\n</section>\n`;
    const cardLinks = html => [...html.matchAll(/<a href="([^"]*)" aria-label="([^"]*)">([^<]*)<\/a>/g)].map(([, href, name, text]) => [text, href, name]);
    const fixtureLinks = [
      [['Visit Site', 'https://webapp.example/', 'Visit Site: Fixture Web Application'], ['Source', 'https://github.com/proof-fixture/web-application', 'Source: Fixture Web Application']],
      [['Source', 'https://github.com/proof-fixture/browser-game', 'Source: Fixture Browser Game']],
      [],
      [['Plugin page', 'https://plugin.example/', 'Plugin page: Fixture WordPress Plugin'], ['Source', 'https://github.com/proof-fixture/wordpress-plugin', 'Source: Fixture WordPress Plugin']],
    ];
    same((await request(server, '/', 'home-build-write')).status, 200, 'Build / Write homepage: HTTP 200');
    const homeHtml = savedHtml('home-build-write');
    const heroActions = homeHtml.match(/<div class="proof-identity-actions proof-identity-hero-actions" aria-label="Primary Links">([\s\S]*?)<\/div>/)?.[1] ?? '';
    same([...heroActions.matchAll(/<a\b[^>]*>[^<]*<\/a>/g)].map(([tag]) => tag), [
      `<a class="proof-button proof-button-primary" href="${site('/projects/')}">See What I Build</a>`,
      `<a class="proof-button proof-button-primary" href="${site('/the-work/')}">Read What I Write</a>`,
    ], 'Homepage hero: the saved buttons, both in the filled primary style');
    const homeOrder = ['<section class="proof-identity-card"', '<div class="proof-identity-build-write">', '<section class="proof-identity-section proof-identity-building"',
      '<section class="proof-identity-section proof-identity-latest-work"', '<section class="proof-identity-section proof-identity-destinations"']
      .map(marker => homeHtml.indexOf(marker));
    check(homeOrder.every((position, index) => position > 0 && (index === 0 || position > homeOrder[index - 1])), 'Homepage: hero, Build / Write (building, then writing), then Start Here');
    const buildWriteHtml = homeHtml.slice(homeOrder[1], homeOrder[4]);
    same((homeHtml.match(/id="proof-identity-latest-work-title"/g) || []).length, 1, 'Homepage: one Latest Writing section');
    check(buildWriteHtml.includes('<h2 id="proof-identity-building-title">What I’m Building</h2>') && buildWriteHtml.includes('<h2 id="proof-identity-latest-work-title">Latest Writing</h2>'), 'Build / Write: both column headings, Latest Writing keeping its ID');
    same([...buildWriteHtml.matchAll(/<li class="proof-identity-project-item proof-item proof-item--list proof-item--links">([\s\S]*?)<\/li>/g)].map(([, item]) => [
      item.match(/<h3 class="proof-identity-project-title proof-item-title">([^<]*)<\/h3>/)?.[1], item.match(/<p class="proof-identity-project-description proof-item-description">([^<]*)<\/p>/)?.[1], cardLinks(item),
    ]), [
      ['Fixture Web Application', 'A synthetic web application card with a linked note whose description runs past the homepage limit, so the homepage trims it to twenty-five words while&hellip;', fixtureLinks[0]],
      ['Fixture Browser Game', 'A synthetic browser game whose only URL is its GitHub repository.', fixtureLinks[1]],
      ['Fixture Recovery Notes', 'A synthetic project without any URLs.', fixtureLinks[2]],
    ], 'Build / Write: the first three project cards, descriptions trimmed to 25 words, with their links');
    same([...buildWriteHtml.matchAll(/<h3 class="proof-identity-latest-title proof-item-title"><a class="proof-identity-latest-link proof-item-link" href="([^"]*)">/g)].map(([, href]) => href), buildWrite.posts, 'Build / Write: the three newest posts, newest first');
    same([...buildWriteHtml.matchAll(/<li class="proof-identity-latest-item proof-item proof-item--list proof-item--destination">([\s\S]*?)<\/li>/g)].map(([, item]) => (item.match(/<a\b/g) || []).length), [1, 1, 1], 'Build / Write: each Latest Writing row has one link');
    same([...buildWriteHtml.matchAll(/<p class="proof-identity-build-write-more"><a href="([^"]*)">([^<]*)<\/a><\/p>/g)].map(([, href, text]) => [text, href]),
      [['All Projects', site('/projects/')], ['All Writing', site('/the-work/')]], 'Build / Write: All Projects and All Writing links');
    check(!homeHtml.includes('<section class="proof-identity-section proof-identity-opportunities"'), 'Homepage: with nothing saved, no Open to Work section');
    check(!homeHtml.includes('speaking, training') && !homeHtml.includes('recovery or rebuilding conversations'), 'Homepage: Open to Work no longer offers speaking, training, or recovery or rebuilding conversations');
    for (const rule of ['.proof-identity-actions.proof-identity-hero-actions{display:grid;', '.proof-identity-build-write{display:grid;', '@media (max-width:880px){.proof-identity-build-write{grid-auto-flow:row;}}', '@media (max-width:640px){.proof-identity-actions.proof-identity-hero-actions{grid-auto-flow:row;}}']) {
      check(inlineCss('home-build-write').includes(rule), `Homepage critical CSS: ${rule}`);
    }
    same((await request(server, '/projects/', 'projects-build-write')).status, 200, 'Build / Write Projects page: HTTP 200');
    const projectsHtml = savedHtml('projects-build-write');
    const projectCards = [...projectsHtml.matchAll(/<article class="proof-project-card proof-item proof-item--card proof-item--links">([\s\S]*?)<\/article>/g)].map(([, card]) => card);
    same(projectCards.map(card => [card.match(/<h3 class="proof-item-title">([^<]*)<\/h3>/)?.[1], cardLinks(card), (card.match(/<p class="proof-project-card-links">/g) || []).length]),
      [['Fixture Web Application', fixtureLinks[0], 1], ['Fixture Browser Game', fixtureLinks[1], 1], ['Fixture Recovery Notes', fixtureLinks[2], 0], ['Fixture WordPress Plugin', fixtureLinks[3], 1]],
      'Projects: plain card titles, each card URL and source URL labeled, no link row without URLs');
    check(projectCards.length === 4 && projectCards.every(card => !/<h3\b[^>]*>\s*<a\b/.test(card)) && projectsHtml.includes('trims it to twenty-five words while the Projects page keeps all of it.'), 'Projects: titles are not links and descriptions are not trimmed');
    // 2.9.3: the class of each section of a Projects page, in order, and
    // whether only white space stands between them, so nothing else can print
    // there. No section of the page holds another.
    const projectsSections = label => {
      const found = [...savedHtml(label).matchAll(/<section class="(proof-[a-z-]+) proof-block"[^>]*>[\s\S]*?<\/section>/g)];
      return { names: found.map(([, name]) => name), adjacent: found.every((match, index) => index === 0 || savedHtml(label).slice(found[index - 1].index + found[index - 1][0].length, match.index).trim() === '') };
    };
    // Projects without Build Activity: the cards, then Project Notes, and
    // nothing of the homepage's section, whatever its settings hold.
    const noSection = label => !/open-to-work|proof-identity-opportunities|phoenix233\.com\/services|Fixture Section Heading|First saved paragraph|Second saved paragraph/.test(savedHtml(label));
    same(projectsSections('projects-build-write'), { names: ['proof-project-cards', 'proof-project-writing'], adjacent: true }, 'Projects page one: the cards, then Project Notes, with nothing between them');
    check(noSection('projects-build-write'), 'Projects page one: with nothing saved, no Open to Work');
    same((await request(server, '/projects/page/2/', 'projects-build-write-page-2')).status, 200, 'Build / Write Projects page two: HTTP 200');
    check(!savedHtml('projects-build-write-page-2').includes('proof-project-open-to-work') && !/class="proof-project-card[ "]/.test(savedHtml('projects-build-write-page-2')), 'Projects page two: no cards and no Open to Work');

    // 2.4.0: a status line under each card title, a Build Notes link after the
    // card's other links when its tag has a published post, Build Notes
    // archives, Open to Work's settings, and the résumé's Writing link.
    const notes = await fixture(server, 'proof_seo_fixture_build_notes');
    same(notes.status, 'PASS', 'Build Notes: real WordPress settings, tags, post statuses, links, status lines, Open to Work and résumé');
    check(notes.checks >= 60, 'Build Notes: exercises the settings, every post status, the links, status lines, archive cards and Open to Work');
    console.log(`PASS: ${notes.checks} real WordPress Build Notes, status line, Open to Work and résumé checks.`);
    const notesLink = ['Build Notes', notes.tags['proof-build-notes'], 'Build Notes: Fixture Web Application'];
    const statusLine = html => html.match(/<p class="proof-project-card-status">([^<]*)<\/p>/)?.[1] ?? null;
    same((await request(server, '/projects/', 'projects-build-notes')).status, 200, 'Build Notes Projects page: HTTP 200');
    const notesCards = [...savedHtml('projects-build-notes').matchAll(/<article class="proof-project-card proof-item proof-item--card proof-item--links">([\s\S]*?)<\/article>/g)].map(([, card]) => card);
    same(notesCards.map(card => [card.match(/<h3 class="proof-item-title">([^<]*)<\/h3>/)?.[1], statusLine(card), cardLinks(card)]), [
      ['Fixture Web Application', 'v0.8.2 · November 2026', [...fixtureLinks[0], notesLink]],
      ['Fixture Browser Game', null, fixtureLinks[1]],
      ['Fixture Recovery Notes', null, fixtureLinks[2]],
      ['Fixture WordPress Plugin', 'Plugin directory · 1.2.0', fixtureLinks[3]],
    ], 'Projects: Build Notes third, only where its tag has a published post; a status line only where one is saved');
    check(/<h3 class="proof-item-title">Fixture Web Application<\/h3>\s*<p class="proof-project-card-status">v0\.8\.2 · November 2026<\/p>\s*<div class="proof-project-card-description proof-item-description">/.test(notesCards[0])
      && /<h3 class="proof-item-title">Fixture Browser Game<\/h3>\s*<div class="proof-project-card-description proof-item-description">/.test(notesCards[1])
      && notesCards.every(card => (card.match(/<p class="proof-project-card-links">/g) || []).length <= 1 && (card.match(/class="proof-project-card-status"/g) || []).length <= 1), 'Projects: the status line right under the card title, and the card markup otherwise unchanged');
    same((await request(server, '/', 'home-build-notes')).status, 200, 'Build Notes homepage: HTTP 200');
    const notesItems = [...savedHtml('home-build-notes').matchAll(/<li class="proof-identity-project-item proof-item proof-item--list proof-item--links">([\s\S]*?)<\/li>/g)].map(([, item]) => item);
    same(notesItems.map(item => [item.match(/<h3 class="proof-identity-project-title proof-item-title">([^<]*)<\/h3>/)?.[1], statusLine(item), cardLinks(item)]), [
      ['Fixture Web Application', 'v0.8.2 · November 2026', [...fixtureLinks[0], notesLink]],
      ['Fixture Browser Game', null, fixtureLinks[1]],
      ['Fixture Recovery Notes', null, fixtureLinks[2]],
    ], 'What I’m Building: the same links and status lines as Projects');
    check(/<h3 class="proof-identity-project-title proof-item-title">Fixture Web Application<\/h3>\s*<p class="proof-project-card-status">v0\.8\.2 · November 2026<\/p>\s*<p class="proof-identity-project-description proof-item-description">/.test(notesItems[0]), 'What I’m Building: the status line right under the card title');
    check(inlineCss('home-build-notes').includes('.proof-project-card-status{margin:0;color:var(--proof-muted,#646464);font-size:.8125rem;line-height:1.45;}'), 'Homepage critical CSS: the status line style');
    const notesHrefs = ['projects-build-notes', 'home-build-notes'].flatMap(label => [...savedHtml(label).matchAll(/<a href="([^"]*)" aria-label="Build Notes: [^"]*">Build Notes<\/a>/g)].map(([, href]) => href));
    same([...new Set(notesHrefs)], [notes.tags['proof-build-notes']], 'Every Build Notes link leads to the one notes tag with published posts');
    // The Build Notes archive, an empty notes tag, a missing one, and an ordinary tag.
    const archiveHeader = label => savedHtml(label).match(/<header class="proof-section-heading proof-block">([\s\S]*?)<\/header>/)?.[1] ?? '';
    const archiveLinks = label => [...archiveHeader(label).matchAll(/<a href="([^"]*)">([^<]*)<\/a>/g)].map(([, href, text]) => [text, href]);
    const archiveItems = label => [...savedHtml(label).matchAll(/<article id="post-(\d+)" class="([^"]*)">/g)].map(([, id, classes]) => [Number(id), classes.split(' ').filter(name => name.startsWith('proof-item'))]);
    const configured = await request(server, new URL(notes.tags['proof-build-notes']).pathname, 'build-notes-archive');
    same(configured.status, 200, 'Build Notes archive: HTTP 200');
    same(configured.ids, notes.archive['proof-build-notes'], 'Build Notes archive: its three published posts, newest first, nothing unpublished');
    same(archiveItems('build-notes-archive'), notes.archive['proof-build-notes'].map(id => [id, ['proof-item', 'proof-item--card', 'proof-item--destination']]), 'Build Notes archive: the shared single-destination item');
    check(archiveHeader('build-notes-archive').includes('<h1 class="proof-page-title">Build Notes: Fixture Web Application</h1>'), 'Build Notes archive: titled Build Notes and the card title');
    same(archiveLinks('build-notes-archive'), [['All Projects', site('/projects/')]], 'Build Notes archive: a link back to Projects');
    const emptyNotes = await request(server, new URL(notes.tags['proof-empty-notes']).pathname, 'build-notes-empty-archive');
    same([emptyNotes.status, emptyNotes.ids], [200, []], 'A notes tag without published posts: HTTP 200 and no posts, so no card links to it');
    check(archiveHeader('build-notes-empty-archive').includes('<h1 class="proof-page-title">Build Notes: Fixture Browser Game</h1>') && savedHtml('build-notes-empty-archive').includes('<p>Nothing found.</p>'), 'A notes tag without published posts is still titled as its card’s Build Notes');
    same((await request(server, '/tag/proof-missing-notes/', 'build-notes-missing-archive')).status, 404, 'A notes tag that does not exist: HTTP 404, and no card links to it');
    const ordinary = await request(server, new URL(notes.tags['proof-ordinary-tag']).pathname, 'ordinary-tag-archive');
    same([ordinary.status, ordinary.ids], [200, notes.archive['proof-ordinary-tag']], 'Ordinary tag archive: HTTP 200 and its post');
    check(archiveHeader('ordinary-tag-archive').includes('<h1 class="proof-page-title">Proof ordinary tag</h1>') && !/Build Notes/i.test(archiveHeader('ordinary-tag-archive')), 'Ordinary tag archive: titled with the tag name');
    same(archiveLinks('ordinary-tag-archive'), [], 'Ordinary tag archive: no Projects link');
    // The document title stays The SEO Framework's, as on every tag archive.
    same(configured.titles, ordinary.titles.map(title => title.replace('Proof ordinary tag', 'Proof build notes')), 'Build Notes archive: the document title is left to The SEO Framework, like any tag archive');
    console.log(`BUILD NOTES DOCUMENT TITLE (The SEO Framework's, unchanged): ${configured.titles.join(' | ')}`);
    same((await request(server, '/category/notes/', 'notes-category-build-notes')).status, 200, 'A category saved as a notes tag: HTTP 200');
    check(/<h1 class="proof-page-title">\s*Notes\s*<\/h1>/.test(savedHtml('notes-category-build-notes')) && !/Build Notes:/i.test(savedHtml('notes-category-build-notes')) && !savedHtml('notes-category-build-notes').includes('proof-build-notes-links'), 'A category whose slug is saved as a notes tag keeps its title');
    // Open to Work's saved copy, on the homepage, in 2.1.0's markup. Since
    // 2.7.0 the copy is a neutral fixture, and with a blank heading, or nothing
    // saved, the homepage does not print the section. Since 2.9.3 Projects
    // prints it in no state: Project Notes follows the cards.
    for (const [state, title, paragraphs] of [
      ['saved', 'Fixture Section Heading', ['First saved paragraph.', 'Second saved paragraph.']],
      ['no-second', 'Fixture Section Heading', ['First saved paragraph.']],
      ['blank', '', ['First saved paragraph.']],
      ['default', '', []],
    ]) {
      same(await fixture(server, 'proof_seo_fixture_open_to_work', [`'${state}'`]), { heading: title, paragraphs }, `Open to Work ${state}: saved copy`);
      same((await request(server, '/', `home-open-to-work-${state}`)).status, 200, `Open to Work ${state}: homepage HTTP 200`);
      same((await request(server, '/projects/', `projects-open-to-work-${state}`)).status, 200, `Open to Work ${state}: Projects HTTP 200`);
      const home = savedHtml(`home-open-to-work-${state}`);
      check(noSection(`projects-open-to-work-${state}`), `Open to Work ${state}: Projects page one prints none of the section`);
      same(projectsSections(`projects-open-to-work-${state}`), { names: ['proof-project-cards', 'proof-project-writing'], adjacent: true }, `Open to Work ${state}: on Projects page one, Project Notes follows the cards`);
      if (!title) {
        check(!home.includes('<section class="proof-identity-section proof-identity-opportunities"'), `Open to Work ${state}: no section on the homepage`);
        continue;
      }
      check(home.includes(openToWork('proof-identity-section proof-identity-opportunities', 'proof-identity-section-heading', 'proof-identity-opportunities-title', title, paragraphs)), `Open to Work ${state}: homepage markup`);
      // 2.9.2: one button in the section, See Services, to the services page.
      const section = home.match(/<section class="proof-identity-section proof-identity-opportunities"[\s\S]*?<\/section>/)?.[0] ?? '';
      same([...section.matchAll(/<a\b[^>]*\bclass="proof-button[^>]*>[^<]*<\/a>/g)].map(([tag]) => tag), [servicesButton], `Services section ${state}: homepage: one button, See Services, to https://phoenix233.com/services.html in the same tab`);
      check(!section.includes('/resume/'), `Services section ${state}: homepage: the section does not link the résumé`);
      const homeAt = ['<section class="proof-identity-section proof-identity-destinations"', '<section class="proof-identity-section proof-identity-opportunities"'].map(marker => home.indexOf(marker));
      check(homeAt[0] > 0 && homeAt[1] > homeAt[0], `Open to Work ${state}: after Start Here on the homepage`);
    }
    same(await fixture(server, 'proof_seo_fixture_open_to_work', [`'saved'`]), { heading: 'Fixture Section Heading', paragraphs: ['First saved paragraph.', 'Second saved paragraph.'] }, 'Open to Work saved again, for Projects page two');
    same((await request(server, '/projects/page/2/', 'projects-open-to-work-saved-page-2')).status, 200, 'Open to Work saved: Projects page two HTTP 200');
    check(noSection('projects-open-to-work-saved-page-2'), 'Open to Work saved: not on Projects page two');
    same(await fixture(server, 'proof_seo_fixture_open_to_work', [`'default'`]), { heading: '', paragraphs: [] }, 'Open to Work removed again');
    // 2.9.2: with the section's copy saved, the homepage is Proof 2.7.0's with
    // the same copy, but for the button. 2.9.3: Projects page one is Proof
    // 2.7.0's but for the section, and page two is Proof 2.7.0's.
    same(await fixture(server, 'proof_seo_fixture_open_to_work', [`'saved'`]), { heading: 'Fixture Section Heading', paragraphs: ['First saved paragraph.', 'Second saved paragraph.'] }, 'services-saved: the section saved, to compare with Proof 2.7.0');
    same(await matchesRelease('services-saved', [['/', 'home-release'], ['/projects/', 'projects-release'], ['/projects/page/2/', 'projects-page-2-release']]), { 'home-release': [], 'projects-release': [], 'projects-page-2-release': [] },
      'services-saved: the homepage is Proof 2.7.0\'s but for the button, Projects page one but for the section, and page two is Proof 2.7.0\'s');
    same(await fixture(server, 'proof_seo_fixture_open_to_work', [`'default'`]), { heading: '', paragraphs: [] }, 'services-saved: the section removed again');
    // The résumé header's fourth link reads Writing and leads to The Work.
    same((await request(server, '/resume/', 'resume')).status, 200, 'Résumé: HTTP 200');
    const resumeActions = savedHtml('resume').match(/<header class="proof-resume-header proof-archive-header proof-block">[\s\S]*?<p class="proof-link-row proof-resume-actions">([\s\S]*?)<\/p>/)?.[1] ?? '';
    same([...resumeActions.matchAll(/<a href="([^"]*)">([^<]*)<\/a>/g)].map(([, href, text]) => [text, href]),
      [['Contact', site('/contact-jim-lunsford/')], ['GitHub', 'https://github.com/jimlunsford'], ['Projects', site('/projects/')], ['Writing', site('/the-work/')]], 'Résumé header: Contact, GitHub, Projects, then Writing, which leads to The Work');
    // 2.9.2: nothing between the summary and the links, and Education &
    // Training ends the page.
    check(/<p class="proof-resume-summary">[^<]*<\/p>\s*<p class="proof-link-row proof-resume-actions">/.test(savedHtml('resume')) && !savedHtml('resume').includes('proof-resume-availability'), 'Résumé header: the links follow the summary, with no line between them');
    const resumeHeadings = [...savedHtml('resume').matchAll(/<h2 id="proof-resume-([a-z-]+)-heading">/g)].map(([, id]) => id);
    same(resumeHeadings, ['capabilities', 'selected-work', 'experience', 'technical', 'receipts', 'training'], 'Résumé: its sections, in order, Education & Training last');
    check(/<ul class="proof-resume-training-list">(?:\s*<li>[^<]*<\/li>)+\s*<\/ul>\s*<\/section>\s*<\/article>/.test(savedHtml('resume')) && !savedHtml('resume').includes('proof-resume-closing'), 'Résumé: the page ends after Education & Training, with no closing section');
    // 2.6.0: Selected Work starts with Free Country, then follows the order
    // used everywhere else.
    const resumeWork = [...savedHtml('resume').matchAll(/<article class="proof-resume-work-item">([\s\S]*?)<\/article>/g)].map(([, item]) => [
      item.match(/<p class="proof-resume-label">([^<]*)<\/p>/)?.[1], item.match(/<h3>([^<]*)<\/h3>/)?.[1], [...item.matchAll(/<a href="([^"]*)">([^<]*)<\/a>/g)].map(([, href, text]) => [text, href]),
    ]);
    same(resumeWork.map(([, title]) => title), ['Free Country', 'Bonumark Stream', 'Legend of the Green Dragon: Resurrection', 'Only Empowerment', 'Proof'], 'Résumé: Selected Work lists Free Country, Bonumark Stream, Legend of the Green Dragon: Resurrection, Only Empowerment, then Proof');
    same(resumeWork[0], ['Browser Game', 'Free Country', [['Source Code', 'https://github.com/jimlunsford/freecountry'], ['Project Website', 'https://freecountrygame.com/']]], 'Résumé: Free Country is labeled Browser Game and links its source code, then its website');
    check(resumeWork.every(([, , links]) => links.length === 2), 'Résumé: every Selected Work entry has its two links');
    // 2.9.4: Free Country's description, and none of the first version's words.
    check(savedHtml('resume').includes(`<p>${freeCountryEntry[2]}`) && !/browser game for phones|an invaded Columbus/.test(savedHtml('resume')), 'Résumé: Free Country has its new description, and the old one is gone');
    // 2.6.0: Follow's YouTube slot, right after LinkedIn. The fixture checks
    // its settings and controls in real WordPress, then saves each state
    // through the Customizer: a URL and a label, an empty URL, and neither.
    // The homepage's Follow list must be the links the theme reads back.
    const followLinks = label => [...(savedHtml(label).match(/<ul class="proof-identity-social-list">([\s\S]*?)<\/ul>/)?.[1] ?? '').matchAll(/<a class="proof-identity-social-link" href="([^"]*)">\s*<span>([^<]*)<\/span>\s*<\/a>/g)].map(([, href, text]) => [text, href]);
    let microblog;
    for (const [state, youTube] of [['saved', ['Fixture Videos', 'https://video.example/@proof-fixture']], ['blank', null], ['default', ['YouTube', 'https://www.youtube.com/@jimlunsford']]]) {
      const follow = await fixture(server, 'proof_seo_fixture_follow', [`'${state}'`]);
      check(follow.checks >= 34, `Follow ${state}: exercises every slot's settings and controls, and saves or removes both YouTube settings`);
      microblog ??= follow.links[0];
      same(follow.links, [microblog, ['X', 'https://x.com/jimlunsford'], ['GitHub', 'https://github.com/jimlunsford'], ['LinkedIn', 'https://www.linkedin.com/in/lunsfordjim/'], ...(youTube ? [youTube] : [])],
        `Follow ${state}: Microblog, X, GitHub and LinkedIn, then ${youTube ? `YouTube as ${youTube[0]}, ${youTube[1]}` : 'no YouTube link'}`);
      same((await request(server, '/', `home-follow-${state}`)).status, 200, `Follow ${state}: homepage HTTP 200`);
      same(followLinks(`home-follow-${state}`), follow.links, `Follow ${state}: the homepage lists those links, in that order`);
    }
    check(microblog[0] === 'Microblog' && microblog[1].startsWith('https://'), 'Follow: the Microblog link comes first');
    console.log(`PASS: Follow's YouTube slot saved, blank and default; ${followLinks('home-follow-default').map(([text]) => text).join(', ')} with nothing saved.`);
    // 2.5.0: with four cards in use, as on the live site, statuses, links and
    // Build Notes, and no new setting saved, the homepage, Projects and the
    // Build Notes archive are Proof 2.4.0's pages. Since 2.5.1 they, the
    // résumé and the other tag archives are Proof 2.5.0's, relabeled. In 2.5.2
    // they were Proof 2.5.1's, and the tag archives' cards lost their category
    // labels. In 2.6.0 they were Proof 2.5.2's: the homepage and Projects took
    // 2.6.0's copy and the homepage its YouTube link, and the résumé its copy
    // and Free Country. In 2.7.0 they were Proof 2.6.0's with the live site's
    // copy, less the default Open to Work section on the homepage and
    // Projects. Since 2.8.0 they are Proof 2.7.0's with the live site's copy,
    // byte for byte. The empty notes tag has no cards.
    const notesArchive = new URL(notes.tags['proof-build-notes']).pathname;
    same(await matchesRelease('four-cards', [['/', 'home-release'], ['/projects/', 'projects-release'], [notesArchive, 'build-notes-release'],
      [new URL(notes.tags['proof-empty-notes']).pathname, 'build-notes-empty-release'], [new URL(notes.tags['proof-ordinary-tag']).pathname, 'ordinary-tag-release'], ['/resume/', 'resume-release']]),
    { 'home-release': [], 'projects-release': [], 'build-notes-release': [], 'build-notes-empty-release': [], 'ordinary-tag-release': [], 'resume-release': [] },
    'four-cards: the homepage, Projects, the résumé and the tag archives are Proof 2.7.0\'s');
    for (const [label, ids] of [['build-notes-release-four-cards', notes.archive['proof-build-notes']], ['ordinary-tag-release-four-cards', notes.archive['proof-ordinary-tag']]]) {
      same(archiveItems(label), ids.map(id => [id, ['proof-item', 'proof-item--card', 'proof-item--destination']]), `${label}: its posts, newest first, in the shared single-destination card`);
      check(feedLabels(savedHtml(label)).length === 0 && !savedHtml(label).includes('proof-item-label'), `${label}: no card has a category label`);
      same(feedLabels(savedHtml(`${label}-${releasedVersion}`)), [], `${label}: Proof ${releasedVersion} printed no category label there either`);
    }
    // 2.5.1: no archive has a kicker. Each tag archive's header starts with its
    // title, as a category archive's does.
    for (const label of ['build-notes-release-four-cards', 'build-notes-empty-release-four-cards', 'ordinary-tag-release-four-cards']) {
      check(/<header class="proof-section-heading proof-block">\n\t\t<h1 class="proof-page-title">/.test(savedHtml(label)) && !archiveHeader(label).includes('proof-kicker') && !/>\s*Archive\s*</.test(archiveHeader(label)), `${label}: no "Archive" kicker; the header starts with the title`);
      check(!savedHtml(`${label}-${releasedVersion}`).includes('<p class="proof-kicker">'), `${label}: Proof ${releasedVersion} printed no kicker there either`);
    }
    check(archiveHeader('build-notes-release-four-cards').includes('<h1 class="proof-page-title">Build Notes: Fixture Web Application</h1>') && archiveLinks('build-notes-release-four-cards').length === 1 && archiveLinks('build-notes-release-four-cards')[0][0] === 'All Projects', 'Build Notes archive: titled Build Notes: Fixture Web Application, with All Projects');
    check(savedHtml('build-notes-release-four-cards').includes('<h2 class="screen-reader-text">Archived Posts</h2>'), 'Build Notes archive: the post list keeps its screen-reader heading, Archived Posts');

    // 2.8.0: Build Activity in real WordPress, with the four cards, their
    // statuses and Build Notes above, and a fifth card whose GitHub Source
    // link names a private repository. A must-use plugin stands in for GitHub
    // and defines PROOF_GITHUB_TOKEN only while the fixture says so; no request
    // leaves the site (see proof_seo_fixture_build_activity()).
    const activity = state => fixture(server, 'proof_seo_fixture_build_activity', [`'${state}'`]);
    const activitySection = label => savedHtml(label).match(buildActivitySection) ?? [];
    const activityScripts = label => savedHtml(label).match(buildActivityScript) ?? [];
    const activityOff = (label, why) => check(activitySection(label).length === 0 && activityScripts(label).length === 0 && !savedHtml(label).includes('proof-build-activity'), `${label}: ${why}, so no Build Activity section and no script`);
    // A calendar date in words, as the theme prints it with 'F j, Y', and
    // with the weekday, with 'l, F j, Y'.
    const longDate = (date, weekday = false) => new Date(`${date}T12:00:00Z`).toLocaleDateString('en-US', { timeZone: 'UTC', ...(weekday ? { weekday: 'long' } : {}), month: 'long', day: 'numeric', year: 'numeric' });
    const dayCount = (from, to) => Math.round((Date.parse(`${to}T00:00:00Z`) - Date.parse(`${from}T00:00:00Z`)) / 86400000) + 1;
    const dayAfter = date => new Date(Date.parse(`${date}T00:00:00Z`) + 86400000).toISOString().slice(0, 10);
    // The stand-in's count for a day, from its date, and GitHub's level for
    // it as the theme saves it.
    const standInCount = date => Math.max(0, parseInt(createHash('md5').update(date).digest('hex').slice(0, 2), 16) % 9 - 3);
    const standInLevel = count => [0, 1, 2, 3, 3, 4][count];
    let report = await activity('install');
    same([report.status, report.checks, report.requests, report.schedule, report.saved], ['PASS', 2, [], false, null], 'Build Activity install: nothing saved, no cron event and no request; the stand-in installed with the token off');
    report = await activity('settings');
    same([report.status, report.checks, report.requests, report.schedule], ['PASS', 13, [], false], 'Build Activity settings: the Customizer section, settings and controls, the username and start date saved through it, the cards in order, and off without the token');
    const start = report.start;
    check(/^\d{4}-\d{2}-\d{2}$/.test(start) && dayCount(start, report.today) === 121, 'Build Activity settings: the start date is 120 days back');
    same((await request(server, '/projects/', 'projects-activity-no-token')).status, 200, 'Build Activity, a username without the token: Projects HTTP 200');
    activityOff('projects-activity-no-token', 'a username without the token');
    report = await activity('report');
    same([report.token, report.enabled, report.schedule, report.requests], [false, false, false, []], 'Build Activity, a username without the token: off, so the page load scheduled no fetch and asked GitHub nothing');
    report = await activity('token');
    same((await request(server, '/projects/', 'projects-activity-no-data')).status, 200, 'Build Activity, on with no data yet: Projects HTTP 200');
    activityOff('projects-activity-no-data', 'on, but nothing fetched yet');
    report = await activity('report');
    same([report.token, report.enabled, report.schedule, report.requests, report.saved], [true, true, 'twicedaily', [], null], 'Build Activity, on: the page load put the fetch on WordPress cron twice a day, and asked GitHub nothing');
    check(report.next > report.time - 600 && report.next <= report.time + 60, 'Build Activity, on: the first fetch is due within a minute of the page load');
    // The fetch, as WordPress cron runs it.
    const fetched = await activity('fetch');
    same([fetched.status, fetched.checks, fetched.requests.length, fetched.changed, fetched.log], ['PASS', 1, 1, true, []], 'Build Activity fetch: one request, the data saved, nothing logged');
    const [asked] = fetched.requests;
    const repoNames = ['web-application', 'browser-game', 'wordpress-plugin', 'private-repo'];
    same([asked.url, asked.method, asked.headers, asked.other_headers, asked.authorization, asked.token_elsewhere, asked.timeout, asked.redirection, asked.limit_response_size],
      ['https://api.github.com/graphql', 'POST', ['Authorization', 'Content-Type', 'Accept', 'User-Agent'], { 'Content-Type': 'application/json', Accept: 'application/json', 'User-Agent': 'Proof WordPress Theme' }, true, false, 20, 0, 1048576],
      'Build Activity fetch: one POST to GitHub\'s GraphQL API, the token only in its Authorization header, 20 seconds at most, no redirect, 1 MB at most');
    const since = asked.variables.since;
    check(typeof since === 'string' && since.startsWith(`${report.today.slice(0, 7)}-01T00:00:00`), 'Build Activity fetch: the month\'s counts start at midnight on the first of the month');
    same(Object.keys(asked.variables), ['login', 'from0', 'to0', 'since', ...repoNames.flatMap((name, index) => [`owner${index}`, `name${index}`, `merged${index}`])], 'Build Activity fetch: the variables are the username, one calendar span, the month, and each card\'s repository, nothing else');
    check(asked.variables.login === 'proof-fixture' && asked.variables.from0.startsWith(`${start}T00:00:00`) && asked.variables.to0.startsWith(fetched.today), 'Build Activity fetch: the calendar from the start date to now');
    same(repoNames.map((name, index) => [asked.variables[`owner${index}`], asked.variables[`name${index}`], asked.variables[`merged${index}`]]), repoNames.map(name => ['proof-fixture', name, `repo:proof-fixture/${name} is:pr is:merged merged:>=${since}`]),
      'Build Activity fetch: the repositories the cards link as their Source, in the cards\' order, each with its merged pull request search');
    check([['user(login: $login)', 1], ['contributionsCollection(', 1], ['repository(owner:', 4], [' isPrivate ', 4], ['search(type: ISSUE', 4]].every(([field, count]) => asked.query.split(field).length - 1 === count) && !['proof-fixture', ...repoNames].some(name => asked.query.includes(name)),
      'Build Activity fetch: the query asks for the user\'s contribution calendar and the four repositories, whether each is private, and names neither the user nor a repository');
    const saved = fetched.saved;
    same([saved.version, saved.login, saved.fetched, saved.start, saved.range, saved.days.length], [1, 'proof-fixture', fetched.today, start, 'start', 121], 'Build Activity fetch: version 1 data for proof-fixture, fetched today, from the saved start date, one entry for each of the 121 days');
    same(saved.days, Array.from({ length: 121 }, (unused, index) => { let date = start; for (let step = 0; step < index; step++) date = dayAfter(date); const count = standInCount(date); return [count, standInLevel(count)]; }),
      'Build Activity fetch: each day\'s count and GitHub\'s level for it, as GitHub sent them');
    same(saved.month, { key: fetched.today.slice(0, 7), commits: 34, merged: 7 }, 'Build Activity fetch: this month\'s counts add up the three public repositories only: 23, 0 and 11 commits, 4, 0 and 3 merged pull requests');
    same(saved.repos, {
      'proof-fixture/web-application': { shipped: { title: 'Fixture Work 69: The Backlog & <Cleanup>', date: '2026-12-17', type: 'pull_request' } },
      'proof-fixture/browser-game': { shipped: { title: 'Fixture phase 5, prompt 1: the radio net', date: '2026-12-07', type: 'pull_request' } },
      'proof-fixture/wordpress-plugin': { shipped: { title: 'v1.2.0', date: '2026-12-05', type: 'release' } },
    }, 'Build Activity fetch: each public repository\'s newest merged pull request or published release, its day in Indianapolis; the private repository dropped');
    same([fetched.outcome, fetched.autoload.map(row => row.option_name), fetched.autoload.every(row => ['no', 'off'].includes(row.autoload))], [{ checked: fetched.today, result: 'saved' }, ['proof_build_activity', 'proof_build_activity_status'], true],
      'Build Activity fetch: the data and the outcome saved in options that WordPress does not autoload');
    same([fetched.token_options, fetched.private_options, fetched.private_saved], [[], [], false], 'Build Activity fetch: the token is in no option, the private repository\'s titles are in no option, and nothing saved names it');
    // The page reads only the saved copy.
    for (const [route, label] of [['/projects/', 'projects-activity'], ['/projects/page/2/', 'projects-activity-page-2'], ['/', 'home-activity']]) {
      same((await request(server, route, label)).status, 200, `Build Activity on: ${route} HTTP 200`);
    }
    same((await activity('report')).requests, [], 'Build Activity on: the page loads asked GitHub nothing');
    activityOff('projects-activity-page-2', 'Projects page two');
    activityOff('home-activity', 'the homepage');
    const projectsActivity = savedHtml('projects-activity'), [activityHtml = ''] = activitySection('projects-activity');
    same([activitySection('projects-activity').length, activityScripts('projects-activity').length], [1, 1], 'Projects page one: one Build Activity section and its script');
    const activityAt = ['<section class="proof-project-cards proof-block"', '<section class="proof-build-activity proof-block"', '<section class="proof-project-writing proof-block"'].map(marker => projectsActivity.indexOf(marker));
    check(activityAt[0] > 0 && activityAt[1] > activityAt[0] && activityAt[2] > activityAt[1] && projectsActivity.indexOf(activityScripts('projects-activity')[0]) > activityAt[2], 'Projects page one: Build Activity after the cards and before Project Notes, its script in the footer');
    const navigationScript = savedHtml('projects-activity').match(/<script [^>]*id="proof-navigation-js"[^>]*><\/script>\n/)?.[0] ?? '';
    check(navigationScript.includes(`${site('/wp-content/themes/proof/assets/js/navigation.js')}?ver=${candidateVersion}"`) && activityScripts('projects-activity')[0] === navigationScript.replace('proof-navigation-js', 'proof-build-activity-js').replace('/assets/js/navigation.js?', '/assets/js/build-activity.js?'),
      'Projects page one: the script, with the theme version, printed as the navigation script is');
    check(activityHtml.startsWith('<section class="proof-build-activity proof-block" aria-labelledby="proof-build-activity-heading">\n\t<div class="proof-section-heading">\n\t\t<h2 id="proof-build-activity-heading">Build Activity</h2>\n'
      + `\t\t<p>Each square is one day since ${longDate(start)}. Darker means more GitHub contributions that day.</p>\n`), 'Build Activity: its heading, and the sentence saying what each square counts since the start date');
    const squares = [...activityHtml.matchAll(/<li class="proof-build-activity-day" data-level="(\d)" data-date="([\d-]+)" title="([^"]*)"><span class="screen-reader-text">([^<]*)<\/span><\/li>/g)].map(([, level, date, title, text]) => [Number(level), date, title, text]);
    same(squares, saved.days.map(([count, level], index) => { let date = start; for (let step = 0; step < index; step++) date = dayAfter(date); const text = `${longDate(date, true)}: ${count === 0 ? 'No contributions' : `${count} contribution${count === 1 ? '' : 's'}`}`; return [level, date, text, text]; }),
      'Build Activity: one square for each saved day, in order, with its level, its date, and its date and count for hover and for screen readers');
    const offset = new Date(`${start}T12:00:00Z`).getUTCDay();
    check(activityHtml.includes(`<ol class="proof-build-activity-days" data-offset="${offset}">`) && (activityHtml.match(/<div class="proof-build-activity-months" aria-hidden="true">([\s\S]*?)<\/div>/)?.[1].match(/<span>/g) ?? []).length === Math.ceil((offset + 121) / 7),
      'Build Activity: the first square on its weekday\'s row, and one month slot for each week');
    const monthName = new Date(`${fetched.today}T12:00:00Z`).toLocaleDateString('en-US', { timeZone: 'UTC', month: 'long' });
    // Active Days: this month's days in the saved calendar with a contribution.
    const activeDays = saved.days.filter(([count], index) => { let date = start; for (let step = 0; step < index; step++) date = dayAfter(date); return count > 0 && date.startsWith(`${fetched.today.slice(0, 7)}-`); }).length;
    same([...activityHtml.matchAll(/<li><span class="proof-build-activity-number">([^<]*)<\/span> <span class="proof-build-activity-label">([^<]*)<\/span><\/li>/g)].map(([, number, label]) => [number, label]),
      [['34', `Project Commits in ${monthName}`], ['7', `Project Pull Requests Merged in ${monthName}`], [String(activeDays), `Active Days in ${monthName}`]], `Build Activity: the month's three counts, labeled with what they count; Active Days is ${activeDays}, this month's days with a contribution`);
    check(!activityHtml.includes('Projects With Commits'), 'Build Activity: no Projects With Commits count');
    const shippedDate = (date, short) => (fetched.today.slice(0, 4) === date.slice(0, 4) ? short : `${short}, ${date.slice(0, 4)}`);
    const shippedRows = label => [...(savedHtml(label).match(/<tbody role="rowgroup">([\s\S]*?)<\/tbody>/)?.[1] ?? '').matchAll(/<tr role="row">\s*<th role="rowheader" scope="row">([^<]*)<\/th>\s*<td role="cell">([^<]*)<\/td>\s*<td role="cell">(?:<time datetime="([^"]*)">([^<]*)<\/time>)?<\/td>\s*<td role="cell">(?:<a href="([^"]*)" aria-label="([^"]*)">Build Notes<\/a>)?<\/td>\s*<\/tr>/g)]
      .map(([, project, shipped, date, text, href, name]) => [project, shipped, date, text, href ? [href, name] : null]);
    const webRow = ['Fixture Web Application', 'Fixture Work 69: The Backlog &amp; &lt;Cleanup&gt;', '2026-12-17', shippedDate('2026-12-17', 'Dec 17'), [notes.tags['proof-build-notes'], 'Build Notes: Fixture Web Application']];
    const gameRow = ['Fixture Browser Game', 'Fixture phase 5, prompt 1: the radio net', '2026-12-07', shippedDate('2026-12-07', 'Dec 7'), null];
    const pluginRow = ['Fixture WordPress Plugin', 'v1.2.0', '2026-12-05', shippedDate('2026-12-05', 'Dec 5'), null];
    same(shippedRows('projects-activity'), [webRow, gameRow, pluginRow], 'Recently Shipped: one row for each card with a public GitHub Source, in the cards\' order, its title escaped, its date, and its card\'s Build Notes link');
    check(activityHtml.includes('<h3 id="proof-build-activity-shipped-heading" class="proof-build-activity-subheading">Recently Shipped</h3>\n\t\t<div class="proof-build-activity-table">\n\t\t\t<table role="table" aria-labelledby="proof-build-activity-shipped-heading">')
      && /<thead role="rowgroup">\s*<tr role="row">\s*<th role="columnheader" scope="col">Project<\/th>\s*<th role="columnheader" scope="col">Latest Shipped<\/th>\s*<th role="columnheader" scope="col">Date<\/th>\s*<th role="columnheader" scope="col">Notes<\/th>\s*<\/tr>\s*<\/thead>/.test(activityHtml),
      'Recently Shipped: a table named by its heading, with column headers Project, Latest Shipped, Date and Notes, each part with its role, in a box that is no tab stop');
    check(activityHtml.includes(`<p class="proof-build-activity-updated">Updated ${longDate(fetched.today)}. <a href="https://github.com/proof-fixture">Full History on GitHub</a></p>\n</section>\n`), 'Build Activity: Updated and the day it was fetched, then Full History on GitHub');
    check(activityHtml.includes('<div class="proof-build-activity-graph" role="region" aria-label="Contribution Graph" tabindex="0">') && /<p class="proof-build-activity-legend" aria-hidden="true">\s*<span>Less<\/span>(\s*<span class="proof-build-activity-swatch" data-level="\d"><\/span>){5}\s*<span>More<\/span>\s*<\/p>/.test(activityHtml),
      'Build Activity: the graph is a labeled region, with its Less and More legend');
    check(!/private/i.test(activityHtml) && !projectsActivity.includes('Private fixture'), 'Build Activity: nothing on the page names the private repository or its titles');
    // With Build Activity on, page one of Projects is Proof 2.7.0's page but
    // for the section and its script; page two and the homepage are Proof
    // 2.7.0's.
    same(await matchesRelease('build-activity', [['/projects/', 'projects-release'], ['/projects/page/2/', 'projects-page-2-release'], ['/', 'home-release']]),
      { 'projects-release': ['Build Activity', 'Build Activity script'], 'projects-page-2-release': [], 'home-release': [] }, 'build-activity: Projects page one adds only the section and its script');
    // 2.9.3: with the section's copy saved, Projects page one still prints
    // none of it and is the same page as with nothing saved: Project Notes
    // follows Build Activity. The homepage prints it. Both are Proof 2.7.0's
    // but for that and Build Activity.
    const activitySections = { names: ['proof-project-cards', 'proof-build-activity', 'proof-project-writing'], adjacent: true };
    same(projectsSections('projects-activity'), activitySections, 'Build Activity on: Projects page one is the cards, Build Activity, then Project Notes, with nothing between them');
    same(await fixture(server, 'proof_seo_fixture_open_to_work', [`'saved'`]), { heading: 'Fixture Section Heading', paragraphs: ['First saved paragraph.', 'Second saved paragraph.'] }, 'build-activity-services-saved: the section saved, with Build Activity on');
    same(await matchesRelease('build-activity-services-saved', [['/projects/', 'projects-release'], ['/projects/page/2/', 'projects-page-2-release'], ['/', 'home-release']]),
      { 'projects-release': ['Build Activity', 'Build Activity script'], 'projects-page-2-release': [], 'home-release': [] }, 'build-activity-services-saved: Projects page one adds Build Activity and loses the section');
    same(projectsSections('projects-release-build-activity-services-saved'), activitySections, 'Build Activity on, the section saved: Project Notes follows Build Activity on Projects page one, with nothing between them');
    check(noSection('projects-release-build-activity-services-saved') && untimed(savedHtml('projects-release-build-activity-services-saved')) === untimed(savedHtml('projects-activity')), 'Build Activity on, the section saved: Projects page one is the page it is with nothing saved, byte for byte');
    check(noSection('projects-page-2-release-build-activity-services-saved'), 'Build Activity on, the section saved: Projects page two prints none of it');
    check(savedHtml('home-release-build-activity-services-saved').includes(openToWork('proof-identity-section proof-identity-opportunities', 'proof-identity-section-heading', 'proof-identity-opportunities-title', 'Fixture Section Heading', ['First saved paragraph.', 'Second saved paragraph.'])), 'Build Activity on, the section saved: the homepage prints it');
    same(await fixture(server, 'proof_seo_fixture_open_to_work', [`'default'`]), { heading: '', paragraphs: [] }, 'build-activity-services-saved: the section removed again');
    // Card order: the table follows the cards.
    same((await activity('order')).shown, ['capsarium', 'bonumark_stream', 'carceris', 'fifth'], 'Build Activity order: card four at position 1 leads the cards with a GitHub Source');
    same((await request(server, '/projects/', 'projects-activity-order')).status, 200, 'Build Activity order: Projects HTTP 200');
    same(shippedRows('projects-activity-order'), [pluginRow, webRow, gameRow], 'Recently Shipped: the rows follow the cards\' new order');
    same((await activity('order-reset')).shown, ['bonumark_stream', 'carceris', 'capsarium', 'fifth'], 'Build Activity order: the position removed');
    // A failed fetch keeps the last good data and its date, and logs why
    // without the token.
    const failed = await activity('fail');
    same([failed.status, failed.requests.length, failed.changed, failed.saved], ['PASS', 1, false, saved], 'Build Activity fail: one request, and the saved data unchanged');
    same(failed.outcome, { checked: failed.today, result: 'proof_build_activity_http' }, 'Build Activity fail: the outcome names the failure');
    check(failed.log.length === 1 && /^\[[^\]]+\] Proof Build Activity: the GitHub fetch failed, so the last good data stays\. GitHub answered HTTP 502\.$/.test(failed.log[0]), 'Build Activity fail: one line logged, saying why');
    same([failed.token_options, failed.log.some(line => line.includes('proof_fixture_token'))], [[], false], 'Build Activity fail: the token is in neither the log nor any option');
    same((await request(server, '/projects/', 'projects-activity-failed')).status, 200, 'Build Activity fail: Projects HTTP 200');
    same(activitySection('projects-activity-failed'), [activityHtml], 'Build Activity fail: the section is the last good data\'s, byte for byte, with its date');
    // With no start date saved, a fetch saves the last 12 months, and the
    // sentence says so. Saved again, the start date brings the same data back.
    const year = await activity('year');
    const [todayYear, todayMonth, todayDay] = year.today.split('-').map(Number);
    const yearStart = new Date(Date.UTC(todayYear - 1, todayMonth - 1, todayDay + 1)).toISOString().slice(0, 10);
    same([year.status, year.checks, year.requests.length, year.changed, year.saved.range, year.saved.start, year.saved.days.length], ['PASS', 1, 1, true, 'year', yearStart, dayCount(yearStart, year.today)],
      `Build Activity, no start date: one fetch saves the last 12 months, ${yearStart} to ${year.today}`);
    same((await request(server, '/projects/', 'projects-activity-year')).status, 200, 'Build Activity, no start date: Projects HTTP 200');
    check((activitySection('projects-activity-year')[0] ?? '').includes('\t\t<p>Each square is one day of the last 12 months. Darker means more GitHub contributions that day.</p>\n'),
      'Build Activity, no start date: "Each square is one day of the last 12 months. Darker means more GitHub contributions that day."');
    const yearReset = await activity('year-reset');
    same([yearReset.status, yearReset.checks, yearReset.requests.length, yearReset.saved], ['PASS', 1, 1, saved], 'Build Activity: the start date saved again, the next fetch saves the same data as before');
    // Without the token the block is off, though the data stays saved.
    await activity('no-token');
    same((await request(server, '/projects/', 'projects-activity-token-removed')).status, 200, 'Build Activity, the token removed: Projects HTTP 200');
    activityOff('projects-activity-token-removed', 'the token removed');
    report = await activity('report');
    same([report.token, report.enabled, report.schedule, report.saved, report.requests], [false, false, false, saved, []], 'Build Activity, the token removed: off, the page load took the fetch off WordPress cron, and the data stays saved');
    same((await activity('cleanup')).status, 'PASS', 'Build Activity: the settings, the fifth card, the saved data, the cron event and the stand-in removed');
    same(await matchesRelease('build-activity-removed', [['/projects/', 'projects-release'], ['/', 'home-release']]), { 'projects-release': [], 'home-release': [] },
      'build-activity-removed: the homepage and Projects are Proof 2.7.0\'s again');
    console.log(`PASS: Build Activity in real WordPress: off with nothing saved, without the token and without data; one fetch through WordPress cron's hook, ${saved.days.length} days and three public repositories saved, the private one dropped; the page reads only the saved copy, Active Days counted from it; a failed fetch keeps it; with no start date a fetch saves and describes the last 12 months.`);

    // 2.5.2: the category label on archive cards. Three posts on one day in
    // 2001, by one author, each in a different category, with one ordinary tag.
    // The fixture first renders archive.php in real WordPress for the Build
    // Notes tag, that tag, the day and the author, and reads
    // proof_show_feed_category for each card and after the loop. Over HTTP the
    // day, the author, the tag, the new category and a search that finds the
    // three were then compared with Proof 2.5.1: only the tag archive lost its
    // labels. In 2.6.0 they were compared with Proof 2.5.2, in 2.7.0 with
    // Proof 2.6.0, and since 2.8.0 with Proof 2.7.0; none differs.
    // The day and the author archives mix categories, so they and the search
    // keep every label, and the category archive never had one.
    const feed = await fixture(server, 'proof_seo_fixture_feed_labels');
    same(feed.status, 'PASS', 'Feed labels: real WordPress archive.php renders of a Build Notes tag, an ordinary tag, a day and an author');
    check(feed.checks >= 20, 'Feed labels: exercises each archive\'s cards, the query var during and after the loop, and a card rendered afterwards');
    console.log(`PASS: ${feed.checks} real WordPress feed label checks.`);
    const feedRoutes = [[new URL(feed.urls.day).pathname, 'feed-day'], [new URL(feed.urls.author).pathname, 'feed-author'], [new URL(feed.urls.tag).pathname, 'feed-tag'],
      [new URL(feed.urls.category).pathname, 'feed-category'], [`/?s=${feed.search}`, 'feed-search']];
    same(await matchesRelease('feed-labels', feedRoutes), nothingApplied(feedRoutes),
      `feed-labels: every page is Proof ${releasedVersion}'s, byte for byte, the tag archive's cards without labels in both`);
    const feedPage = label => savedHtml(`${label}-feed-labels`);
    for (const label of ['feed-day', 'feed-author', 'feed-tag', 'feed-category', 'feed-search']) {
      same(parse(feedPage(label)).ids, label === 'feed-category' ? feed.posts.slice(2) : feed.posts, `${label}: its posts, newest first`);
    }
    same(feedLabels(feedPage('feed-day')), feed.labels, 'Day archive: every card keeps its category label: Projects, Notes, and Proof Feed & Labels escaped');
    same(feedLabels(feedPage('feed-author')), feed.labels, 'Author archive: every card keeps its category label');
    same(feedLabels(feedPage('feed-search')), feed.labels, 'Search results: every card keeps its category label, as before');
    same([feedLabels(feedPage('feed-tag')), feedLabels(feedPage('feed-category'))], [[], []], 'Tag and category archives: no card has a category label');
    check(isTagArchive(feedPage('feed-tag')) && !['feed-day', 'feed-author', 'feed-category', 'feed-search'].some(label => isTagArchive(feedPage(label))), 'Only the tag archive has WordPress\'s tag body class');
    // The cards themselves: the tag archive's are the day archive's without
    // their labels, byte for byte, and the category archive's one card is the
    // tag archive's card for the same post.
    const unlabeledCards = feedCards(feedPage('feed-day')).map(card => card.replace(feedLabel, ''));
    same(feedCards(feedPage('feed-tag')), unlabeledCards, 'Tag archive: its cards are the day archive\'s cards without their labels, byte for byte');
    same(feedCards(feedPage('feed-category')), unlabeledCards.slice(2), 'Category archive: its card is the tag archive\'s card for the same post, byte for byte');
    same((await fixture(server, 'proof_seo_fixture_feed_labels_cleanup')).status, 'PASS', 'Feed labels: posts, category, tag and author removed');

    // 2.5.0: the fifth card and each card's Position, over HTTP on Projects
    // and the homepage, for every kind of order.
    const order = await fixture(server, 'proof_seo_fixture_card_order');
    same(order.status, 'PASS', 'Card order: real WordPress settings, Customizer saves, sanitize_callbacks and the filled fifth card');
    check(order.checks >= 100, 'Card order: exercises every card\'s settings and controls, every sanitize_callback, both Customizer saves and the fifth card');
    console.log(`PASS: ${order.checks} real WordPress fifth card and Position checks. Core functions named directly as a sanitize_callback: ${Object.entries(order.direct).map(([name, count]) => `${name}() (${count} parameter${count === 1 ? '' : 's'})`).join(', ')}.`);
    const fifthLinks = [['Visit Site', 'https://fifth.example/', 'Visit Site: Fixture Fifth Project'], ['Source', 'https://github.com/proof-fixture/fifth-project', 'Source: Fixture Fifth Project'], ['Build Notes', order.tag, 'Build Notes: Fixture Fifth Project']];
    const everyCard = {
      bonumark_stream: ['Fixture Web Application', 'v0.8.2 · November 2026', [...fixtureLinks[0], notesLink]],
      carceris: ['Fixture Browser Game', null, fixtureLinks[1]],
      bonumark: ['Fixture Recovery Notes', null, fixtureLinks[2]],
      capsarium: ['Fixture WordPress Plugin', 'Plugin directory · 1.2.0', fixtureLinks[3]],
      fifth: ['Fixture Fifth Project', 'v0.1.0 · December 2026', fifthLinks],
    };
    const orders = {
      'fifth-last': [['bonumark_stream', 'carceris', 'bonumark', 'capsarium', 'fifth'], 'shown with no position, the fifth card is last'],
      'fifth-first': [['fifth', 'bonumark_stream', 'carceris', 'bonumark', 'capsarium'], 'at position 1, the fifth card is first and the four follow in key order'],
      'fifth-third': [['bonumark_stream', 'carceris', 'fifth', 'bonumark', 'capsarium'], 'at position 3, the fifth card is third'],
      tie: [['capsarium', 'fifth', 'bonumark_stream', 'carceris', 'bonumark'], 'card four and the fifth card both at 1 keep key order'],
      'card-one-third': [['carceris', 'bonumark', 'bonumark_stream', 'capsarium', 'fifth'], 'card one at 3 moves down to third'],
      'fifth-first-hidden': [['bonumark_stream', 'carceris', 'bonumark', 'capsarium'], 'hidden, the fifth card at 1 shows nowhere'],
    };
    const cardRows = (html, item, title) => [...html.matchAll(new RegExp(`<${item} class="${item === 'article' ? 'proof-project-card' : 'proof-identity-project-item'} proof-item proof-item--(?:card|list) proof-item--links">([\\s\\S]*?)<\\/${item}>`, 'g'))]
      .map(([, card]) => [card.match(new RegExp(`<h3 class="${title}">([^<]*)<\\/h3>`))?.[1], statusLine(card), cardLinks(card)]);
    for (const [state, [shown, meaning]] of Object.entries(orders)) {
      same((await fixture(server, 'proof_seo_fixture_card_order_state', [`'${state}'`])).shown, shown, `Card order ${state}: ${meaning}`);
      same((await request(server, '/projects/', `projects-order-${state}`)).status, 200, `Card order ${state}: Projects HTTP 200`);
      same(cardRows(savedHtml(`projects-order-${state}`), 'article', 'proof-item-title'), shown.map(key => everyCard[key]), `Card order ${state}, Projects: ${shown.length} cards in that order, each with its own status line and links`);
      same((await request(server, '/', `home-order-${state}`)).status, 200, `Card order ${state}: homepage HTTP 200`);
      same(cardRows(savedHtml(`home-order-${state}`), 'li', 'proof-identity-project-title proof-item-title'), shown.slice(0, 3).map(key => everyCard[key]), `Card order ${state}, homepage: What I’m Building shows the first three of them, in the same order`);
    }
    // The fifth card is the same shared card on both pages, with its status
    // line right under its title.
    await fixture(server, 'proof_seo_fixture_card_order_state', [`'fifth-first'`]);
    same((await request(server, '/projects/', 'projects-fifth-first')).status, 200, 'Fifth card first: Projects HTTP 200');
    same((await request(server, '/', 'home-fifth-first')).status, 200, 'Fifth card first: homepage HTTP 200');
    check(/<div class="proof-project-grid">\s*<article class="proof-project-card proof-item proof-item--card proof-item--links">\s*<h3 class="proof-item-title">Fixture Fifth Project<\/h3>\s*<p class="proof-project-card-status">v0\.1\.0 · December 2026<\/p>\s*<div class="proof-project-card-description proof-item-description">\s*<p>A synthetic fifth project, new in 2\.5\.0, with every field filled in\.<\/p>\s*<\/div>\s*<p class="proof-project-card-links">/.test(savedHtml('projects-fifth-first')), 'Projects: the fifth card leads the grid as a shared card: title, status line, full description, link row');
    check(/<ul class="proof-identity-project-list proof-item-list">\s*<li class="proof-identity-project-item proof-item proof-item--list proof-item--links">\s*<h3 class="proof-identity-project-title proof-item-title">Fixture Fifth Project<\/h3>\s*<p class="proof-project-card-status">v0\.1\.0 · December 2026<\/p>\s*<p class="proof-identity-project-description proof-item-description">A synthetic fifth project, new in 2\.5\.0, with every field filled in\.<\/p>\s*<p class="proof-project-card-links">/.test(savedHtml('home-fifth-first')), 'What I’m Building: the fifth card leads the column with its status line, summary and link row');
    // The fifth card's Build Notes archive: its tag's posts, titled for the card, with a link to Projects.
    const fifthNotes = await request(server, new URL(order.tag).pathname, 'build-notes-fifth-archive');
    same([fifthNotes.status, fifthNotes.ids], [200, order.posts], 'Fifth card Build Notes archive: HTTP 200 and the two tagged posts, newest first');
    check(archiveHeader('build-notes-fifth-archive').includes('<h1 class="proof-page-title">Build Notes: Fixture Fifth Project</h1>'), 'Fifth card Build Notes archive: titled Build Notes: Fixture Fifth Project');
    same(archiveLinks('build-notes-fifth-archive'), [['All Projects', site('/projects/')]], 'Fifth card Build Notes archive: a link back to Projects');
    same((await fixture(server, 'proof_seo_fixture_card_order_cleanup')).status, 'PASS', 'Card order: the fifth card, every position and the fifth notes tag removed');
    // With them removed, the pages are the release's again (since 2.8.0 Proof
    // 2.7.0's).
    same(await matchesRelease('positions-removed', [['/', 'home-release'], ['/projects/', 'projects-release']]), { 'home-release': [], 'projects-release': [] },
      'positions-removed: the homepage and Projects are Proof 2.7.0\'s again');

    same((await fixture(server, 'proof_seo_fixture_build_notes_cleanup')).status, 'PASS', 'Build Notes: fixture posts, tags, résumé page and settings removed');
    same((await fixture(server, 'proof_seo_fixture_build_write_cleanup')).status, 'PASS', 'Build / Write: fixture posts removed and settings restored');

    // A search without results offers the 404 page's search form and recovery routes.
    same((await request(server, '/proof-missing-fixture/', 'not-found')).status, 404, 'Unknown address: HTTP 404');
    const noMatch = await request(server, '/?s=proof-no-match-fixture', 'search-no-results');
    same(noMatch.status, 200, 'Search without results: HTTP 200');
    same(noMatch.ids, [], 'Search without results: no articles');
    check(savedHtml('search-no-results').includes('Nothing matched your search.'), 'Search without results: message');
    const routes = label => savedHtml(label).match(/<section class="proof-block">\s*<div class="proof-section-heading">\s*<h2>Get Back on Track<\/h2>[\s\S]*?<\/section>/)?.[0];
    const routeLinks = [...(routes('not-found') ?? '').matchAll(/<h3 class="proof-item-title"><a class="proof-item-link" href="([^"]+)">([^<]+)<\/a><\/h3>/g)].map(([, href, text]) => [text, href]);
    same(routeLinks.map(([text]) => text), ['Start Here', 'Articles', 'Recovery Standards', 'Discipline Dispatch', 'Recovery Beyond AA', 'About Jim Lunsford'], '404: six recovery routes');
    same(routeLinks[5][1], site('/about/'), '404: the About route links the About page\'s address');
    same(routes('search-no-results'), routes('not-found'), 'Search without results: the 404 recovery routes, unchanged');
    const searchForm = (label, wrapper) => savedHtml(label).match(new RegExp(`<div class="${wrapper}">\\s*(<form[\\s\\S]*?</form>)`))?.[1]
      .replace(/proof-search-field-\d+/g, 'proof-search-field').replace(/ value="[^"]*"/, ' value=""');
    check(searchForm('not-found', 'proof-404-search'), '404: search form');
    same(searchForm('search-no-results', 'proof-search-results-form'), searchForm('not-found', 'proof-404-search'), 'Search without results: the 404 search form');
    check(savedHtml('search-no-results').includes('value="proof-no-match-fixture"'), 'Search without results: form keeps the query');
    const searchPage = await request(server, searchUrl, 'search-page');
    same(searchPage.status, 200, 'No-JavaScript Search link destination: HTTP 200');
    check(savedHtml('search-page').includes('<h1 class="proof-page-title">Search Results</h1>') && searchForm('search-page', 'proof-search-results-form'), 'No-JavaScript Search link destination: search page and form');
    console.log(`SEARCH ROBOTS: no results [${noMatch.robots}], empty query [${searchPage.robots}]`);

    const allProjects = [];
    for (let page = 1; page <= 5; page++) {
      const route = page === 1 ? '/projects/' : `/projects/page/${page}/`;
      const result = await request(server, route, `projects-${page}`);
      valid(result, data.projects.slice((page - 1) * 6, page * 6), 'WebPage');
      allProjects.push(...result.ids);
    }
    same(allProjects, data.projects, 'All 25 Projects posts appear exactly once across five pages');
    for (const page of [6, 999]) missing(await request(server, `/projects/page/${page}/`, `projects-missing-${page}`));
    for (const [source, destination, offset] of [
      ['/category/projects/', '/projects/', 0],
      ['/category/projects/page/2/', '/projects/page/3/', 12],
      ['/category/projects/page/3/', '/projects/page/5/', 24],
    ]) {
      const label = `alias-${offset}`;
      const redirect = await request(server, source, label);
      same(redirect.status, 301, `${source}: permanent alias redirect`);
      same(new URL(redirect.location, server.serverUrl).href, new URL(destination, server.serverUrl).href, `${source}: exact preserved offset destination`);
      valid(await request(server, destination, `${label}-destination`), data.projects.slice(offset, offset + 6), 'WebPage');
    }
    missing(await request(server, '/category/projects/page/4/', 'alias-missing'), true);

    // Keep the historical 25-post coverage above and exercise the current count
    // plus the thresholds at which pagination appears or disappears.
    for (const count of [28, 12, 6, 5]) {
      const { projects } = await fixture(server, 'proof_seo_fixture_resize_projects', [count]);
      same(projects.length, count, 'Fixture publication count');
      const last = Math.ceil(count / 6);
      let overviewTitle;
      for (let page = 1; page <= last; page++) {
        const route = page === 1 ? '/projects/' : `/projects/page/${page}/`;
        const label = `projects-${count}-page-${page}`;
        const result = await request(server, route, label);
        valid(result, projects.slice((page - 1) * 6, page * 6), 'WebPage');
        const html = readFileSync(join(evidence, `${label}.html`), 'utf8');
        // Match compact category archives: visible H1 stays unnumbered on later pages.
        const heading = 'Projects';
        check(html.includes(`<h1 class="proof-page-title">${heading}</h1>`), `${label}: heading`);
        check(html.includes('>Project Notes</h2>'), `${label}: retained listing`);
        same((html.match(/class="proof-project-card[ "]/g) || []).length, page === 1 ? 4 : 0, `${label}: curated cards`);
        same(html.includes('id="proof-project-cards-heading"'), page === 1, `${label}: curated section`);
        same(html.includes('open-to-work'), false, `${label}: no Open to Work`);
        same(html.includes('class="proof-archive-description"'), page === 1, `${label}: introduction`);
        const overview = new URL('/projects/', result.url).href;
        same(html.includes(`href="${overview}">Projects overview</a>`), false, `${label}: no extra overview link`);
        same((html.match(/<h1 class="proof-page-title">/g) || []).length, 1, `${label}: one visible Projects heading`);
        same(result.titles.length, 1, `${label}: exactly one browser title`);
        if (page === 1) {
          overviewTitle = result.titles[0];
          check(overviewTitle.includes('Projects: Tools, Software, and Systems'), 'TSF editorial title retained');
        } else {
          same(result.titles[0], `Page ${page}: ${overviewTitle}`, `${label}: numbered editorial title and branding`);
        }
        const nav = html.match(/<nav class="proof-pagination"[^>]*>([\s\S]*?)<\/nav>/)?.[1] || '';
        same(Boolean(nav), last > 1, `${label}: pagination visibility`);
        if (nav) {
          check(nav.includes(`aria-current="page" class="page-numbers current">${page}</span>`), `${label}: current page`);
          const links = [...nav.matchAll(/<a\b[^>]*>/g)].map(([tag]) => attrs(tag));
          for (const [kind, target] of [['prev', page - 1], ['next', page + 1]]) {
            const expected = target < 1 || target > last ? [] : [target === 1 ? overview : `${overview}page/${target}/`];
            same(links.filter(link => link.class.split(' ').includes(kind)).map(link => link.href), expected, `${label}: ${kind} link`);
          }
        }
      }
      missing(await request(server, `/projects/page/${last + 1}/`, `projects-${count}-missing`));
    }

    data = await fixture(server, 'proof_seo_fixture_add_law_stories');
    valid(await request(server, law, 'law-many'), [data.feature, ...data.law_recent.slice(0, 12)]);
    valid(await request(server, `${law}page/2/`, 'law-many-page2'), data.law_recent.slice(12));
    missing(await request(server, `${law}page/3/`, 'law-many-page3'), true);
    data = await fixture(server, 'proof_seo_fixture_unpublish_feature');
    valid(await request(server, law, 'law-unpublished'), data.law_recent.slice(0, 12));
    valid(await request(server, `${law}page/2/`, 'law-unpublished-page2'), data.law_recent.slice(12));
    const unpublishedHtml = readFileSync(join(evidence, 'law-unpublished.html'), 'utf8');
    check(!unpublishedHtml.includes('Featured Stories') && !unpublishedHtml.includes('/why-i-loved-the-work/'), 'Draft featured article exposes neither card nor Start Here link');
    valid(await request(server, '/category/notes/', 'notes-after'), data.notes);
    const resumeFeed = await fixture(server, 'proof_seo_fixture_resume_feed');
    same(resumeFeed.status, 'PASS', 'Resume feed publication transitions and eligibility');
    check(resumeFeed.checks >= 20, 'Resume feed exercises filtering, replacement, excerpts, and empty results');
    console.log(`PASS: ${resumeFeed.checks} real WordPress resume feed checks.`);

    // 2.1.0: The Work's "Browse All Writing" index. Its categories are added last
    // so no earlier listing or archive above changes.
    const writing = await fixture(server, 'proof_seo_fixture_add_writing_categories');
    const writingIndex = await fixture(server, 'proof_seo_fixture_writing_index');
    same(writingIndex.status, 'PASS', 'Writing index: real WordPress selection, order, cleanup and escaping');
    check(writingIndex.checks >= 17, 'Writing index: exercises order, exclusions, descriptions, configuration and escaping');
    console.log(`PASS: ${writingIndex.checks} real WordPress writing index checks.`);
    const expectedIndex = [
      ['Law Enforcement Corrections', '14 posts'], ['Articles', '3 posts'], ['Discipline Dispatch', '2 posts'],
      ['Recovery Standards', '2 posts'], ['Notes', '1 post'],
    ];
    const browseSectionOf = html => html.match(/<section class="proof-work-browse proof-block">([\s\S]*?)<\/section>/)?.[1] ?? '';
    const browseCards = html => [...browseSectionOf(html).matchAll(/<article class="proof-route-card proof-work-browse-card proof-item proof-item--card proof-item--destination">\s*<h3 class="proof-item-title"><a class="proof-item-link" href="([^"]*)">([^<]*)<\/a><\/h3>\s*<p class="proof-work-browse-count proof-item-meta">([^<]*)<\/p>\s*(?:<p class="proof-item-description">([^<]*)<\/p>\s*)?<\/article>/g)]
      .map(([, href, name, count, description]) => ({ href, name, count, description: description ?? '' }));
    for (const [route, label] of [['/the-work/', 'the-work-index'], ['/work-template-fixture/', 'work-template-index']]) {
      same((await request(server, route, label)).status, 200, `${label}: HTTP 200`);
      const html = savedHtml(label);
      const section = browseSectionOf(html);
      const cards = browseCards(html);
      same((section.match(/<h2>Browse All Writing<\/h2>/g) || []).length, 1, `${label}: one Browse All Writing heading`);
      same((section.match(/<article\b/g) || []).length, cards.length, `${label}: every card has a linked h3 name and a count`);
      same(cards.map(card => [card.name, card.count]), expectedIndex, `${label}: categories with published posts, most first, then by name`);
      same(cards.map(card => card.href), expectedIndex.map(([name]) => writing.links[name]), `${label}: category archive links`);
      for (const excluded of ['Projects', 'Project child fixture', 'Empty writing fixture', 'Draft writing fixture', 'Future writing fixture', 'Uncategorized']) {
        check(!section.includes(`>${excluded}</a>`), `${label}: ${excluded} not listed`);
      }
      same(cards[1].description, 'Long-form writing that teaches one idea &amp; its practice.', `${label}: plain-text description`);
      same(cards[3].description, `Direct writing &amp; standards ${'word '.repeat(24).trim()}&hellip;`, `${label}: stored markup removed and description trimmed`);
      check(!/<(script|img|form)\b|onerror=|\[mailpoet/i.test(section), `${label}: no stored markup or shortcode in the index`);
      const order = ['proof-work-start-here', 'proof-work-browse', 'proof-home-problems'].map(name => html.indexOf(`<section class="${name}`));
      check(order[0] > 0 && order[0] < order[1] && order[1] < order[2], `${label}: index follows Start Here and precedes the problem routes`);
    }
    // 2.7.0: AI & Tech (slug ai-tech) leads Browse All Writing once it has a
    // published post, though it has the fewest; the rest keep their order.
    // In 2.7.0 The Work was Proof 2.6.0's page but for that card's place; since
    // 2.8.0 it is Proof 2.7.0's, byte for byte. AI & Tech is removed again
    // before the series posts are added.
    const lead = await fixture(server, 'proof_seo_fixture_writing_lead', [`'add'`]);
    same(lead.status, 'PASS', 'Writing lead: AI & Tech added, with one published post');
    same(await matchesRelease('writing-lead', [['/the-work/', 'the-work-lead']]), { 'the-work-lead': [] },
      'writing-lead: The Work is Proof 2.7.0\'s, AI & Tech first in both');
    same(browseCards(savedHtml('the-work-lead-writing-lead')).map(card => [card.name, card.count, card.href]), [['AI &amp; Tech', '1 post', lead.url], ...expectedIndex.map(([name, count]) => [name, count, writing.links[name]])],
      'The Work: AI & Tech first, with its one post, then the rest, most posts first, then by name');
    same(browseCards(savedHtml(`the-work-lead-writing-lead-${releasedVersion}`)).map(card => card.name), ['AI &amp; Tech', 'Law Enforcement Corrections', 'Articles', 'Discipline Dispatch', 'Recovery Standards', 'Notes'],
      `Proof ${releasedVersion} lists AI & Tech first too`);
    same((await fixture(server, 'proof_seo_fixture_writing_lead', [`'remove'`])).status, 'PASS', 'Writing lead: AI & Tech removed');

    // 2.3.0: previous and next inside a series. Its posts are added last, after
    // the writing index above has counted the categories.
    const series = await fixture(server, 'proof_seo_fixture_series');
    same(series.status, 'PASS', 'Series: real WordPress setting, selection, order, template and escaping');
    check(series.checks >= 45, 'Series: exercises the setting, first, middle and last posts, ties, two series, non-series primary categories, child categories and unpublished posts');
    console.log(`PASS: ${series.checks} real WordPress series checks.`);
    const seriesNav = label => {
      const html = savedHtml(label);
      const nav = html.match(/<nav class="proof-series-nav" aria-label="([^"]*)">([\s\S]*?)<\/nav>/);
      if (!nav) return null;
      return {
        name: nav[1],
        rows: [...nav[2].matchAll(/<li class="([^"]*)">([\s\S]*?)<\/li>/g)].map(([, kind, row]) => ({
          kind, label: row.match(/<p class="proof-item-label" id="([^"]*)">([^<]*)<\/p>/)?.slice(1) ?? null,
          links: [...row.matchAll(/<p class="proof-item-title"><a\b([^>]*)>([^<]*)<\/a><\/p>/g)].map(([, tag, text]) => ({ ...attrs(tag), text })),
          anchors: (row.match(/<a\b/g) || []).length,
        })),
      };
    };
    const seriesRow = (key, name, target) => ({
      kind: `proof-series-${key} proof-item proof-item--list proof-item--destination`,
      label: [`proof-series-${key}-label`, `${key === 'previous' ? 'Previous' : 'Next'} in ${name}`],
      links: [{ class: 'proof-item-link', href: series.posts[target].url, rel: key === 'previous' ? 'prev' : 'next', 'aria-describedby': `proof-series-${key}-label`, text: series.posts[target].title }],
      anchors: 1,
    });
    const seriesAll = (name, slug, count) => ({
      kind: 'proof-series-all proof-item proof-item--list proof-item--destination', label: null,
      links: [{ class: 'proof-item-link', href: series.archives[slug], text: `All ${name} Posts (${count})` }], anchors: 1,
    });
    const rs = ['Recovery Standards', 'recovery-standards', 8];
    const seriesCases = [
      ['first', 'rs1', 'Recovery Standards', [seriesRow('next', 'Recovery Standards', 'rs0'), seriesAll(...rs)]],
      ['middle', 'b', 'Recovery Standards', [seriesRow('previous', 'Recovery Standards', 'a'), seriesRow('next', 'Recovery Standards', 'c'), seriesAll(...rs)]],
      ['tie', 'c', 'Recovery Standards', [seriesRow('previous', 'Recovery Standards', 'b'), seriesRow('next', 'Recovery Standards', 'alpha'), seriesAll(...rs)]],
      ['last', 'newest', 'Recovery Standards', [seriesRow('previous', 'Recovery Standards', 'two'), seriesAll(...rs)]],
      ['non-series-primary', 'alpha', 'Recovery Standards', [seriesRow('previous', 'Recovery Standards', 'c'), seriesRow('next', 'Recovery Standards', 'two'), seriesAll(...rs)]],
      ['two-series', 'two', 'Discipline Dispatch', [seriesRow('previous', 'Discipline Dispatch', 'dd0'), seriesAll('Discipline Dispatch', 'discipline-dispatch', 3)]],
      ['outside', 'article', null, null],
      ['child-category', 'child', null, null],
      ['note', 'note', null, null],
    ];
    for (const [name, key, seriesName, rows] of seriesCases) {
      const label = `series-${name}`;
      same((await request(server, new URL(series.posts[key].url).pathname, label)).status, 200, `${label}: HTTP 200`);
      const nav = seriesNav(label);
      if (!rows) { same(nav, null, `${label}: no series navigation outside a series`); continue; }
      same(nav, { name: `${seriesName} Series`, rows }, `${label}: ${seriesName} Series rows, one link each, labeled and in order`);
      const html = savedHtml(label);
      const at = ['<div class="proof-entry-content">', '<nav class="proof-series-nav"', '<section class="proof-post-footer-block proof-about-writing">'].map(marker => html.indexOf(marker));
      check(at[0] > 0 && at[0] < at[1] && at[1] < at[2] && /<\/div>\s*<nav class="proof-series-nav"/.test(html), `${label}: after the post content, before About This Writing`);
      same((html.match(/<nav class="proof-series-nav"/g) || []).length, 1, `${label}: one series block`);
    }
    // The archive link goes to the series archive, which lists the series posts.
    same((await request(server, new URL(series.archives['recovery-standards']).pathname, 'series-archive')).status, 200, 'Series archive: HTTP 200');
    for (const key of ['rs1', 'rs0', 'a', 'b', 'c', 'alpha', 'two', 'newest']) {
      check(savedHtml('series-archive').includes(`<a class="proof-item-link" href="${series.posts[key].url}">`), `Series archive lists ${key}`);
    }
    // An empty setting turns the feature off; removing it turns it back on.
    for (const [value, slugs] of [['', []], ['discipline-dispatch', ['discipline-dispatch']], [null, ['recovery-standards', 'discipline-dispatch']]]) {
      same((await fixture(server, 'proof_seo_fixture_series_setting', [JSON.stringify(value)])).slugs, slugs, `Series setting ${JSON.stringify(value)}: series slugs`);
      const label = `series-setting-${value === null ? 'default' : value || 'empty'}`;
      await request(server, new URL(series.posts.b.url).pathname, label);
      same(seriesNav(label)?.name ?? null, value === null ? 'Recovery Standards Series' : null, `${label}: Recovery Standards post ${value === null ? 'shows' : 'hides'} its series block`);
      await request(server, new URL(series.posts.two.url).pathname, `${label}-two`);
      same(seriesNav(`${label}-two`)?.name ?? null, value === '' ? null : 'Discipline Dispatch Series', `${label}: post in both series ${value === '' ? 'hides' : 'shows'} Discipline Dispatch`);
    }

    // 2.5.1: the rest of the labels it title-cases, where a page prints them: a
    // Topic Hub page, and an ordinary page and a post, each in two pages; a
    // series post and the Discipline Dispatch archive; a paginated category
    // archive; The Work with its writing index; Projects; the homepage;
    // searches with and without results; and the 404 page. Each was Proof
    // 2.5.0's page, relabeled, and in 2.5.2 Proof 2.5.1's, byte for byte: none
    // is a tag archive. In 2.6.0 each was Proof 2.5.2's, but for 2.6.0's
    // changes on the homepage, Projects and the two posts. In 2.7.0 each was
    // Proof 2.6.0's with the live site's copy, but for the default Open to
    // Work section on the homepage and Projects. Since 2.8.0 each is Proof
    // 2.7.0's with the live site's copy, byte for byte. Then the labels Jim
    // checks live are read from the candidate's pages.
    const labelPages = await fixture(server, 'proof_seo_fixture_labels');
    same(labelPages.status, 'PASS', '2.5.1 label pages: a Topic Hub page, a page and a post in two pages, and Discipline Dispatch\'s Start Here post');
    const pathOf = url => new URL(url).pathname;
    const labelRoutes = [
      [pathOf(labelPages.urls.hub), 'topic-hub-release'], [`${pathOf(labelPages.urls.hub)}2/`, 'topic-hub-page-2-release'], [pathOf(labelPages.urls.page), 'paged-page-release'],
      [pathOf(labelPages.urls.post), 'paged-post-release'], [pathOf(series.posts.b.url), 'series-post-release'], [pathOf(series.archives['discipline-dispatch']), 'series-archive-release'],
      [law, 'law-paged-release'], ['/the-work/', 'the-work-release'], ['/projects/', 'projects-release'], ['/', 'home-release'], ['/?s=fixture', 'search-release'],
      ['/?s=proof-no-match-fixture', 'search-no-results-release'], ['/proof-missing-fixture/', 'not-found-release', 404],
    ];
    same(await matchesRelease('labels', labelRoutes), nothingApplied(labelRoutes),
      'labels: every page is Proof 2.7.0\'s');
    // 2.5.2: search results keep their category labels; the category archives do not have them.
    // A card has a label when its post has a category (WordPress's category-*
    // post class); the search also finds pages, which have none.
    const hasCategory = card => /\bcategory-[\w-]+/.test(card.match(/^<article [^>]*class="([^"]*)"/)?.[1] ?? '');
    const searchCards = feedCards(savedHtml('search-release-labels'));
    check(searchCards.some(hasCategory) && searchCards.every(card => feedLabels(card).length === (hasCategory(card) ? 1 : 0)),
      `Search results: each of the ${searchCards.filter(hasCategory).length} posts keeps its category label, and the ${searchCards.filter(card => !hasCategory(card)).length} pages have none, as before`);
    for (const label of ['series-archive-release-labels', 'law-paged-release-labels']) {
      check(feedCards(savedHtml(label)).length > 0 && feedLabels(savedHtml(label)).length === 0, `${label}: a category archive's cards have no category label, as before`);
    }
    // The Topic Hub template does not run the loop, so wp_link_pages() has no
    // pages to link and prints nothing there, in Proof 2.5.0 to 2.8.0 (the
    // comparison above holds them to the same bytes). Page Sections is
    // read from the ordinary page in two pages below.
    const hubHtml = savedHtml('topic-hub-release-labels');
    check(hubHtml.includes('<p class="proof-kicker">Topic Hub</p>'), 'Topic Hub page: its kicker reads Topic Hub');
    check(hubHtml.includes('<p class="proof-kicker">Start Here Path</p>'), 'Topic Hub page: the Start Here Path kicker');
    check(hubHtml.includes('<h2>Core Reading</h2>'), 'Topic Hub page: the Core Reading heading');
    check(!hubHtml.includes('proof-page-links') || hubHtml.includes('<nav class="proof-page-links" aria-label="Page Sections">'), 'Topic Hub page: page links, if any, are named Page Sections');
    console.log(`TOPIC HUB PAGE LINKS (a hub page in two pages): ${hubHtml.includes('proof-page-links') ? 'printed, named Page Sections' : `none printed; the template does not run the loop, as in Proof ${releasedVersion}`}.`);
    check(savedHtml('paged-page-release-labels').includes('<nav class="proof-page-links" aria-label="Page Sections">'), 'A page in two pages: Page Sections');
    const pagedPost = savedHtml('paged-post-release-labels');
    check(pagedPost.includes('<nav class="proof-page-links" aria-label="Post Pages">') && pagedPost.includes('<aside class="proof-context-rail" aria-label="Post Context">') && pagedPost.includes('<aside class="proof-meta-rail" aria-label="Post Metadata">')
      && pagedPost.includes('<p class="proof-meta-label">Reading Time</p>') && pagedPost.includes('<strong>Reading Time:</strong>'), 'A post in two pages: Post Pages, Post Context, Post Metadata and Reading Time');
    const seriesPost = seriesNav('series-post-release-labels');
    check(seriesPost?.name === 'Recovery Standards Series' && seriesPost.rows.at(-1).links[0].text === 'All Recovery Standards Posts (8)', 'A Recovery Standards post: its series is named Recovery Standards Series, and its All link reads All Recovery Standards Posts (8)');
    const ddArchive = savedHtml('series-archive-release-labels');
    check(ddArchive.includes(`<a href="${labelPages.urls.start_here}">Start Here</a>`) && ddArchive.includes('<h2>Recent Posts</h2>') && !ddArchive.includes('proof-kicker'), 'The Discipline Dispatch archive: Start Here and Recent Posts, and no kicker');
    check(savedHtml('law-paged-release-labels').includes('<nav class="proof-pagination" aria-label="Posts Pagination">'), 'A category archive in two pages: Posts Pagination');
    const searchHtml = savedHtml('search-release-labels');
    check(searchHtml.includes('<h2 class="screen-reader-text">Search Results</h2>') && searchHtml.includes('aria-label="Posts Pagination"') && searchHtml.includes('<h2 class="screen-reader-text">Posts Pagination</h2>') && !/Posts pagination/.test(searchHtml), 'Search results: Search Results, and WordPress\'s pagination named Posts Pagination');
    for (const label of ['home-release-labels', 'not-found-release-labels', 'series-post-release-labels', 'the-work-release-labels']) {
      const html = savedHtml(label);
      check(html.includes('>Skip to Content</a>') && html.includes('aria-label="Primary Menu"') && />Search For:<\/label>/.test(html), `${label}: Skip to Content, Primary Menu and Search For:`);
    }
    check(savedHtml('the-work-release-labels').includes('<h2>New Here? Start Here.</h2>') && savedHtml('the-work-release-labels').includes('<h2>Browse All Writing</h2>') && savedHtml('the-work-release-labels').includes('<h2>Start With the Problem You Are Facing</h2>'), 'The Work: "New Here? Start Here.", Browse All Writing, and Start With the Problem You Are Facing');
    same((await fixture(server, 'proof_seo_fixture_labels_cleanup')).status, 'PASS', '2.5.1 label pages removed');
    console.log(`2.8.0 CHANGES TO PROOF ${releasedVersion}'S PAGES: ${Object.entries(changed).map(([page, names]) => `${page} (${names.join(', ')})`).join('; ') || 'none'}. Every other page compared was Proof ${releasedVersion}'s, byte for byte, but for About's address (2.9.1) and 2.9.2's, 2.9.3's and 2.9.4's changes: ${Object.entries(servicesChanges).map(([page, names]) => `${page} (${names.join(', ')})`).join('; ')}.`);

    // 2.9.0: the footer copyright setting, in real WordPress. Empty, every
    // page's footer is Proof 2.7.0's (the comparisons above); saved, it prints
    // in the same element and class, and links keep only href, target and rel.
    {
      const footerLine = html => html.match(/<p class="proof-footer-copyright">([\s\S]*?)<\/p>/)?.[1];
      const line = 'Copyright © 2023 Jim Lunsford. All rights reserved. A Phoenix 2:33 LLC Project.';
      await request(server, '/the-work/', 'footer-copyright-empty');
      check(/^\s*&copy; \d{4} .+\.\s*$/.test(footerLine(savedHtml('footer-copyright-empty')) ?? ''), 'footer: with the setting empty, the line is the year and the site name');
      const saved = await fixture(server, 'proof_seo_fixture_footer_copyright', [`'${line}'`]);
      same(saved.saved, line, 'footer: the setting saves the line as typed');
      await request(server, '/the-work/', 'footer-copyright-set');
      const set = savedHtml('footer-copyright-set');
      same(footerLine(set), line, 'footer: the saved line prints in .proof-footer-copyright');
      same(set.match(/class="proof-footer-copyright"/g).length, 1, 'footer: one copyright element');
      check(set.includes('<a href="https://phoenix233.com" rel="noopener noreferrer">Phoenix 2:33 LLC</a>'), 'footer: the related-sites row keeps its Phoenix 2:33 LLC link');
      check(untimed(set).replace(/<p class="proof-footer-copyright">[\s\S]*?<\/p>/, '') === untimed(savedHtml('footer-copyright-empty')).replace(/<p class="proof-footer-copyright">[\s\S]*?<\/p>/, ''), 'footer: nothing else on the page changes');
      const linked = await fixture(server, 'proof_seo_fixture_footer_copyright', [`'A <a href="https://phoenix233.com" target="_blank" rel="noopener" onclick="x()">Phoenix 2:33 LLC</a> Project.<script>x()</script>'`]);
      same(linked.saved, 'A <a href="https://phoenix233.com" target="_blank" rel="noopener">Phoenix 2:33 LLC</a> Project.x()', 'footer: real wp_kses keeps a link\'s href, target and rel, drops the script tag and every other attribute');
      await fixture(server, 'proof_seo_fixture_footer_copyright');
      await request(server, '/the-work/', 'footer-copyright-removed');
      same(untimed(savedHtml('footer-copyright-removed')), untimed(savedHtml('footer-copyright-empty')), 'footer: with the setting removed, the page is the empty page again');
      console.log('PASS: footer copyright: empty, saved, linked and removed in real WordPress.');
    }

    // 2.3.0: every saved page: no "Read more" link, and no single-destination
    // item with more than its title link.
    for (const { label } of ledger.filter(entry => entry.label)) {
      const html = savedHtml(label);
      check(!/read more/i.test(html.replace(/<script\b[\s\S]*?<\/script>/gi, '')), `${label}: no Read more`);
      const items = [...html.matchAll(/<(article|li)\b[^>]*\bclass="[^"]*\bproof-item--destination\b[^"]*"[^>]*>([\s\S]*?)<\/\1>/g)];
      check(items.every(([, , item]) => (item.match(/<a\b/g) || []).length === 1 && /<(h3|p) class="([\w-]+ )?proof-item-title"><a class="([\w-]+ )?proof-item-link" href=/.test(item)), `${label}: every single-destination item has one link, its title`);
    }
  } finally { await server[Symbol.asyncDispose](); }

  // Run the SAME canonical assertion against the actual original failing tree.
  // This is a separate temporary checkout, never a change to the candidate.
  const historical = join(temp, 'historical-proof');
  mkdirSync(historical);
  const archive = execFileSync('git', ['archive', historicalCommit], { cwd: theme, maxBuffer: 20 * 1024 * 1024 });
  execFileSync('tar', ['-x', '-C', historical], { input: archive });
  const old = await start(historical);
  try {
    const data = await fixture(old, 'proof_seo_fixture_seed');
    const result = await request(old, '/category/law-enforcement-corrections/', 'historical-law-sole');
    let rejection;
    try { valid(result, [data.feature]); } catch (error) { rejection = error; }
    check(rejection?.message.includes('exactly one self canonical'), 'Original 2.0.14 is rejected by the real canonical assertion');
    same(result.canonical, [], 'Historical sole-feature regression actually omits canonical');
    check(result.robots.includes('noindex'), 'Historical sole-feature regression actually emits noindex');
    console.log(`EXPECTED NEGATIVE CONTROL: ${historicalCommit}: ${rejection.message.split('\n')[0]}`);
  } finally { await old[Symbol.asyncDispose](); }
  status = 'PASS';
  console.log(`PASS: ${assertions} real WordPress/TSF HTTP integration assertions, including historical negative control.`);
} finally {
  writeFileSync(join(evidence, 'http-results.json'), JSON.stringify({ status, stack: stackName, assertions, results: ledger }, null, 2));
  rmSync(temp, { recursive: true, force: true });
}
