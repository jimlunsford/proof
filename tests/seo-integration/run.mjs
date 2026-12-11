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
// 2.6.0: Proof 2.5.2, the live release. With no new setting saved, the
// candidate must render every page it is compared on exactly as Proof 2.5.2
// does, but for the copy 2.6.0 rewords, the YouTube link it adds to Follow,
// and Free Country, which it adds to the résumé's Selected Work (see reword()
// below). Before 2.6.0 the release was 2.5.1 (12cdf14), less the category
// labels on its tag archives' cards; before 2.5.2 it was 2.5.0 (708b1c4),
// relabeled to 2.5.1's labels; and before 2.5.1 it was 2.4.0 (5fb7cb5).
const releasedCommit = '634b0725eeac4b188fbe3d00bac213737f8617b0';
const releasedTheme = 'proof-2-5-2';
const releasedVersion = '2.5.2';
const candidateVersion = '2.6.0';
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
// 2.6.0: each passage it rewords where it prints with no setting saved, as
// Proof 2.5.2 prints it and as 2.6.0 does: Open to Work's first paragraph
// (the homepage and Projects page one), the homepage's identity line and
// short bio, the author block on a post, the résumé's headline, summary,
// Selected Work introduction and Opportunities line, and the LinkedIn address
// in the homepage's Follow list. Each is copied from the two releases' files
// and escaped as its template prints it.
const rewordings = [
  ['Open to Work',
    '<p>I’m interested in remote employment and the right role in the Columbus, Indiana area, particularly in web applications, WordPress, publishing systems, testing, and technical operations.</p>',
    '<p>I’m interested in remote employment and the right role in the Columbus, Indiana area, particularly in web applications, WordPress, publishing software, testing, and technical operations.</p>'],
  ['identity line',
    '<p class="proof-identity-line">I build tools, write when something is worth saying, and share work from a life I had to rebuild.</p>',
    '<p class="proof-identity-line">I build and maintain web applications, browser games, and publishing software, using AI workflows I built for coding and publishing. I write about AI and technology, and I&#039;ve published books on discipline and recovery.</p>'],
  ['short bio',
    '<p class="proof-identity-bio">My work comes from recovery, discipline, ownership, fatherhood, fitness, night shifts, software projects, and the daily choice to keep becoming the man I said I was going to be.</p>',
    '<p class="proof-identity-bio">I build on my own time because I love the work. If something I\'ve built or written helps you, it did its job.</p>'],
  ['author block',
    '<p>Jim Lunsford builds tools, writes when something matters, keeps his standards, and shares lessons from recovery, law enforcement, corrections, fitness, and real life.</p>',
    '<p>Jim Lunsford builds and maintains web applications, browser games, and publishing software, using AI workflows he built for coding and publishing. He writes about AI and technology, and has published books on discipline and recovery.</p>'],
  ['résumé headline',
    '<p class="proof-resume-headline">Web Applications | Product Development | Publishing Systems | Technical Operations</p>',
    '<p class="proof-resume-headline">Web Applications | Product Development | Publishing Software | Technical Operations</p>'],
  ['résumé summary',
    '<p class="proof-resume-summary">I build and maintain web applications, publishing systems, and WordPress software. My work includes original products, custom themes, and the modernization of legacy applications. I define requirements, direct AI-assisted implementation, evaluate the results, and manage testing, documentation, deployment, and ongoing maintenance. My background also includes government IT, computer repair, staff training, and operational roles requiring independent judgment and accurate documentation.</p>',
    '<p class="proof-resume-summary">I build and maintain web applications, browser games, and publishing software. My work includes original products, custom themes, and the modernization of a legacy PHP game. I define requirements, direct AI-assisted implementation, evaluate the results, and manage testing, documentation, deployment, and ongoing maintenance. My background also includes government IT, computer repair, staff training, and operational roles requiring independent judgment and accurate documentation.</p>'],
  ['Selected Work introduction',
    '<p>I manage projects from initial requirements through production use. These examples show the applications and publishing systems I direct, test, release, and maintain.</p>',
    '<p>I manage projects from initial requirements through production use. These examples show the applications, games, and publishing software I direct, test, release, and maintain.</p>'],
  ['Opportunities line',
    '<p>I am interested in roles involving web applications, WordPress and publishing systems, product implementation, QA and testing, technical support, documentation, or technical operations.</p>',
    '<p>I am interested in roles involving web applications, WordPress and publishing software, product implementation, QA and testing, technical support, documentation, or technical operations.</p>'],
  ['LinkedIn address',
    'href="https://linkedin.com/in/jim-lunsford-63421a6"',
    'href="https://www.linkedin.com/in/lunsfordjim/"'],
];
// 2.6.0: Follow lists YouTube right after LinkedIn. Each link is printed as
// the loop in template-parts/home/identity-hub.php prints it, from the first
// tab of its item to the tabs before the next item or the end of the list.
const linkedInItem = '\t\t\t\t\t<li class="proof-identity-social-item">\n\t\t\t\t\t\t<a class="proof-identity-social-link" href="https://www.linkedin.com/in/lunsfordjim/">\n\t\t\t\t\t\t\t<span>LinkedIn</span>\n\t\t\t\t\t\t</a>\n\t\t\t\t\t</li>\n\t\t\t\t';
const youTubeItem = linkedInItem.replace('https://www.linkedin.com/in/lunsfordjim/', 'https://www.youtube.com/@jimlunsford').replace('<span>LinkedIn</span>', '<span>YouTube</span>');
// 2.6.0: the résumé's Selected Work. Proof 2.5.2 lists Bonumark Stream, Only
// Empowerment, Legend of the Green Dragon: Resurrection and Proof. 2.6.0
// lists Free Country first, then Bonumark Stream, Legend of the Green Dragon:
// Resurrection, Only Empowerment and Proof. Each entry is printed as the loop
// in page-resume.php prints it, and Free Country's is Bonumark Stream's with
// its label, title, description and link addresses in place of Bonumark
// Stream's.
const releasedWork = ['Bonumark Stream', 'Only Empowerment', 'Legend of the Green Dragon: Resurrection', 'Proof'];
const freeCountry = [
  ['<p class="proof-resume-label">Publishing Platform</p>',
    '<p class="proof-resume-label">Browser Game</p>'],
  ['<h3>Bonumark Stream</h3>',
    '<h3>Free Country</h3>'],
  ['<p>An open-source publishing platform supporting short-form posts, media, customizable themes, content portability, and optional ActivityPub federation. I direct product requirements, development priorities, testing, documentation, and releases. The work includes defining the separation between application behavior and theme presentation, evaluating publishing workflows, and maintaining a production installation for everyday use. Project technologies: PHP, MariaDB/MySQL.</p>',
    '<p>A free-to-play browser game for phones, set in an invaded Columbus, Indiana. I planned it in a design document and build plan, then directed it phase by phase: each phase goes through reviewed pull requests, is deployed to a dev server, and is played through before the next one starts. The code is public on GitHub. Project technologies: PHP, MariaDB.</p>'],
  ['<a href="https://github.com/jimlunsford/bonumarkstream">Source Code</a>',
    '<a href="https://github.com/jimlunsford/freecountry">Source Code</a>'],
  ['<a href="https://bonumark.org/">Project Website</a>',
    '<a href="https://freecountrygame.com/">Project Website</a>'],
];
const workItems = html => [...html.matchAll(/\t\t\t\t\t\t<article class="proof-resume-work-item">[\s\S]*?<\/article>\n\t\t\t\t\t/g)];
const workTitle = item => item.match(/<h3>([^<]*)<\/h3>/)?.[1];
// Proof 2.5.2's page as 2.6.0 prints it: its copy, the YouTube link after
// LinkedIn, and Free Country first in Selected Work with Legend of the Green
// Dragon: Resurrection before Only Empowerment. Each change made is added to
// applied, once for each place it is made. A page that already prints 2.6.0's
// copy is left as it is.
function reword(html, applied) {
  let out = html;
  for (const [name, before, after] of rewordings) {
    const parts = out.split(before);
    parts.slice(1).forEach(() => applied?.push(name));
    out = parts.join(after);
  }
  if (out.includes(linkedInItem) && !out.includes(linkedInItem + youTubeItem)) {
    out = out.split(linkedInItem).join(linkedInItem + youTubeItem);
    applied?.push('YouTube link');
  }
  const items = workItems(out);
  if (items.map(([item]) => workTitle(item)).join('\n') === releasedWork.join('\n')) {
    const [bonumark, empowerment, legend, proof] = items.map(([item]) => item);
    const free = freeCountry.reduce((item, [from, to]) => item.split(from).join(to), bonumark);
    out = out.slice(0, items[0].index) + free + bonumark + legend + empowerment + proof + out.slice(items.at(-1).index + proof.length);
    applied?.push('Selected Work');
  }
  return out;
}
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
  // 2.5.0: the previous release from its commit (since 2.6.0 Proof 2.5.2), in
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
    // candidate changes on purpose. Since 2.6.0 the release is Proof 2.5.2, and
    // its pages take 2.6.0's copy, the YouTube link and Free Country (see
    // reword() above). Only Proof 2.5.2's theme folder and version, in its
    // asset URLs and body class, are read as the candidate's. Two things that
    // differ on their own are set aside in both: The SEO Framework's timing
    // comment, new on every request, and the file time after the theme version
    // in asset URLs (functions.php adds it; Proof 2.5.2's files carry their
    // commit's time). The candidate's own pages must already print 2.6.0's
    // copy, and its tag archives no category label: rewording or unlabeling
    // them changes nothing.
    const untimed = html => html.replace(/(<!-- \/ The SEO Framework by [^|]*\| )[0-9.]+ms meta \| [0-9.]+ms boot -->/g, '$1…ms meta | …ms boot -->')
      .replace(/(\/themes\/proof\/[^"'\s]*?ver=[0-9.]+)-[0-9]+(?=["'&\s])/g, '$1-…');
    const releaseVersion = new RegExp(`(\\/themes\\/proof\\/[^"'\\s]*?ver=)${releasedVersion.replaceAll('.', '\\.')}\\b`, 'g');
    const asCandidate = (html, applied) => reword(untimed(html.replaceAll(`/themes/${releasedTheme}/`, '/themes/proof/').replaceAll(`wp-theme-${releasedTheme}`, 'wp-theme-proof')
      .replace(releaseVersion, (match, url) => `${url}${candidateVersion}`)), applied);
    // Every change made to the release's pages, by state and page.
    const reworded = {};
    const matchesRelease = async (state, routes) => {
      const applied = {};
      for (const [route, label, status = 200] of routes) same((await request(server, route, `${label}-${state}`)).status, status, `${state}, candidate: ${route} HTTP ${status}`);
      same(await fixture(server, 'proof_seo_fixture_use_theme', [`'${releasedTheme}'`]), { stylesheet: releasedTheme, version: releasedVersion }, `${state}: Proof ${releasedVersion} active, with the same settings`);
      for (const [route, label, status = 200] of routes) same((await request(server, route, `${label}-${state}-${releasedVersion}`)).status, status, `${state}, Proof ${releasedVersion}: ${route} HTTP ${status}`);
      same(await fixture(server, 'proof_seo_fixture_use_theme', [`'proof'`]), { stylesheet: 'proof', version: candidateVersion }, `${state}: the candidate active again`);
      for (const [route, label] of routes) {
        applied[label] = [];
        const candidate = untimed(savedHtml(`${label}-${state}`)), release = savedHtml(`${label}-${state}-${releasedVersion}`), expected = asCandidate(release, applied[label]);
        let at = 0;
        while (at < candidate.length && candidate[at] === expected[at]) at++;
        check(release.includes(`/themes/${releasedTheme}/`) && !candidate.includes(releasedTheme), `${state}: ${route} came from each theme in turn`);
        check(candidate === expected, `${state}: ${route} is Proof ${releasedVersion}'s page byte for byte, but for the theme folder, version, times and 2.6.0's copy, YouTube link and Free Country${candidate === expected ? '' : ` (first difference at ${at}: ${JSON.stringify(candidate.slice(Math.max(0, at - 60), at + 60))} against ${JSON.stringify(expected.slice(Math.max(0, at - 60), at + 60))})`}`);
        check(isTagArchive(candidate) === isTagArchive(release), `${state}: ${route} is ${isTagArchive(release) ? '' : 'not '}a tag archive with either theme`);
        check(unlabel(candidate) === candidate && (!isTagArchive(candidate) || feedLabels(candidate).length === 0), `${state}: ${route} prints no category label on a tag archive's cards`);
        check(reword(candidate) === candidate, `${state}: ${route} prints 2.6.0's copy, and none of the copy it replaces`);
      }
      Object.entries(applied).filter(([, names]) => names.length).forEach(([label, names]) => { reworded[`${state}: ${label}`] = names; });
      console.log(`PASS: ${state}: ${routes.map(([route]) => route).join(', ')} identical to Proof ${releasedVersion} (${releasedCommit.slice(0, 7)}), but for 2.6.0's changes: ${Object.entries(applied).filter(([, names]) => names.length).map(([label, names]) => `${label} (${names.join(', ')})`).join('; ') || 'none'}.`);
      return applied;
    };
    const nothingApplied = routes => Object.fromEntries(routes.map(([, label]) => [label, []]));
    // 2.6.0: what changes on the homepage, on Projects page one and on the
    // résumé, with no setting saved. A post changes its author block.
    const homeChanges = ['Open to Work', 'identity line', 'short bio', 'LinkedIn address', 'YouTube link'];
    const projectsChanges = ['Open to Work'];
    const resumeChanges = ['résumé headline', 'résumé summary', 'Selected Work introduction', 'Opportunities line', 'Selected Work'];
    // 2.5.1: before any card is saved the homepage shows the default hero
    // button, Visit the Microblog, and The Work its default problem routes.
    // 2.5.2: none of these pages is a tag archive, and the Notes category
    // archive's cards have no label, as a category archive's never have.
    // 2.6.0: the homepage, Projects and the post take 2.6.0's copy, and the
    // homepage its YouTube link; The Work and the Notes archive are Proof
    // 2.5.2's byte for byte.
    const seededRoutes = [['/', 'home-release'], ['/projects/', 'projects-release'], ['/the-work/', 'the-work-release'], ['/unrelated-note/', 'article-release'], ['/category/notes/', 'notes-category-release']];
    same(await matchesRelease('seeded', seededRoutes), { ...nothingApplied(seededRoutes), 'home-release': homeChanges, 'projects-release': projectsChanges, 'article-release': ['author block'] },
      'seeded: the homepage, Projects and the post take 2.6.0\'s changes, and nothing else differs from Proof 2.5.2');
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
    // card links, and Open to Work on the homepage and on Projects page one.
    const buildWrite = await fixture(server, 'proof_seo_fixture_build_write');
    same(buildWrite.status, 'PASS', 'Build / Write: real WordPress settings, links, summaries, selection, rendering and empty states');
    check(buildWrite.checks >= 50, 'Build / Write: exercises the source URL settings, links, summaries, selection, rendering and empty states');
    console.log(`PASS: ${buildWrite.checks} real WordPress Build / Write checks.`);
    const site = route => new URL(route, server.serverUrl).href;
    // Since 2.4.0 the heading and paragraphs are settings, and the default
    // second paragraph offers selected project work only. Since 2.6.0 the
    // default first paragraph names publishing software.
    const openToWorkDefaults = ['I’m interested in remote employment and the right role in the Columbus, Indiana area, particularly in web applications, WordPress, publishing software, testing, and technical operations.', 'I’m also open to selected project work.'];
    const openToWork = (section, heading, id, title = 'Open to Work', paragraphs = openToWorkDefaults) => `<section class="${section}" aria-labelledby="${id}">\n\t<div class="${heading}">\n\t\t<h2 id="${id}">${title}</h2>\n`
      + paragraphs.map(paragraph => `\t\t<p>${paragraph}</p>\n`).join('') + '\t</div>\n\t<div class="proof-identity-actions">\n'
      + `\t\t<a class="proof-button proof-button-primary" href="${site('/resume/')}">View Résumé</a>\n\t\t<a href="${site('/work-with-jim/')}">Work With Jim</a>\n\t\t<a href="${site('/contact-jim-lunsford/')}">Contact</a>\n\t</div>\n</section>\n`;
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
      '<section class="proof-identity-section proof-identity-latest-work"', '<section class="proof-identity-section proof-identity-destinations"', '<section class="proof-identity-section proof-identity-opportunities"']
      .map(marker => homeHtml.indexOf(marker));
    check(homeOrder.every((position, index) => position > 0 && (index === 0 || position > homeOrder[index - 1])), 'Homepage: hero, Build / Write (building, then writing), Start Here, then Open to Work');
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
    check(homeHtml.includes(openToWork('proof-identity-section proof-identity-opportunities', 'proof-identity-section-heading', 'proof-identity-opportunities-title')), 'Homepage: Open to Work markup exactly as in 2.1.0, but for the 2.4.0 second paragraph');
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
    const projectsOrder = ['<section class="proof-project-cards proof-block"', openToWork('proof-project-open-to-work proof-block', 'proof-section-heading', 'proof-project-open-to-work-heading'), '<section class="proof-project-writing proof-block"']
      .map(marker => projectsHtml.indexOf(marker));
    check(projectsOrder.every((position, index) => position > 0 && (index === 0 || position > projectsOrder[index - 1])), 'Projects page one: Open to Work, with the homepage copy and links, between the cards and Project Notes');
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
    // Open to Work's saved copy, on the homepage and Projects page one.
    for (const [state, title, paragraphs] of [
      ['saved', 'Available for Work', ['First saved paragraph.', 'Second saved paragraph.']],
      ['no-second', 'Open to Work', openToWorkDefaults.slice(0, 1)],
      ['blank', 'Open to Work', []],
      ['default', 'Open to Work', openToWorkDefaults],
    ]) {
      same(await fixture(server, 'proof_seo_fixture_open_to_work', [`'${state}'`]), { heading: title, paragraphs }, `Open to Work ${state}: saved copy`);
      same((await request(server, '/', `home-open-to-work-${state}`)).status, 200, `Open to Work ${state}: homepage HTTP 200`);
      check(savedHtml(`home-open-to-work-${state}`).includes(openToWork('proof-identity-section proof-identity-opportunities', 'proof-identity-section-heading', 'proof-identity-opportunities-title', title, paragraphs)), `Open to Work ${state}: homepage markup`);
      same((await request(server, '/projects/', `projects-open-to-work-${state}`)).status, 200, `Open to Work ${state}: Projects HTTP 200`);
      check(savedHtml(`projects-open-to-work-${state}`).includes(openToWork('proof-project-open-to-work proof-block', 'proof-section-heading', 'proof-project-open-to-work-heading', title, paragraphs)), `Open to Work ${state}: Projects page one markup`);
    }
    // The résumé header's fourth link reads Writing and leads to The Work.
    same((await request(server, '/resume/', 'resume')).status, 200, 'Résumé: HTTP 200');
    const resumeActions = savedHtml('resume').match(/<header class="proof-resume-header proof-archive-header proof-block">[\s\S]*?<p class="proof-link-row proof-resume-actions">([\s\S]*?)<\/p>/)?.[1] ?? '';
    same([...resumeActions.matchAll(/<a href="([^"]*)">([^<]*)<\/a>/g)].map(([, href, text]) => [text, href]),
      [['Contact', site('/contact-jim-lunsford/')], ['GitHub', 'https://github.com/jimlunsford'], ['Projects', site('/projects/')], ['Writing', site('/the-work/')]], 'Résumé header: Contact, GitHub, Projects, then Writing, which leads to The Work');
    // 2.6.0: Selected Work starts with Free Country, then follows the order
    // used everywhere else.
    const resumeWork = [...savedHtml('resume').matchAll(/<article class="proof-resume-work-item">([\s\S]*?)<\/article>/g)].map(([, item]) => [
      item.match(/<p class="proof-resume-label">([^<]*)<\/p>/)?.[1], item.match(/<h3>([^<]*)<\/h3>/)?.[1], [...item.matchAll(/<a href="([^"]*)">([^<]*)<\/a>/g)].map(([, href, text]) => [text, href]),
    ]);
    same(resumeWork.map(([, title]) => title), ['Free Country', 'Bonumark Stream', 'Legend of the Green Dragon: Resurrection', 'Only Empowerment', 'Proof'], 'Résumé: Selected Work lists Free Country, Bonumark Stream, Legend of the Green Dragon: Resurrection, Only Empowerment, then Proof');
    same(resumeWork[0], ['Browser Game', 'Free Country', [['Source Code', 'https://github.com/jimlunsford/freecountry'], ['Project Website', 'https://freecountrygame.com/']]], 'Résumé: Free Country is labeled Browser Game and links its source code, then its website');
    check(resumeWork.every(([, , links]) => links.length === 2), 'Résumé: every Selected Work entry has its two links');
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
    // labels. Since 2.6.0 they are Proof 2.5.2's: the homepage and Projects
    // take 2.6.0's copy and the homepage its YouTube link, the résumé takes its
    // copy and Free Country, and the tag archives are unchanged. The empty
    // notes tag has no cards.
    const notesArchive = new URL(notes.tags['proof-build-notes']).pathname;
    same(await matchesRelease('four-cards', [['/', 'home-release'], ['/projects/', 'projects-release'], [notesArchive, 'build-notes-release'],
      [new URL(notes.tags['proof-empty-notes']).pathname, 'build-notes-empty-release'], [new URL(notes.tags['proof-ordinary-tag']).pathname, 'ordinary-tag-release'], ['/resume/', 'resume-release']]),
    { 'home-release': homeChanges, 'projects-release': projectsChanges, 'build-notes-release': [], 'build-notes-empty-release': [], 'ordinary-tag-release': [], 'resume-release': resumeChanges },
    'four-cards: the homepage, Projects and the résumé take 2.6.0\'s changes, and the tag archives are Proof 2.5.2\'s');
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

    // 2.5.2: the category label on archive cards. Three posts on one day in
    // 2001, by one author, each in a different category, with one ordinary tag.
    // The fixture first renders archive.php in real WordPress for the Build
    // Notes tag, that tag, the day and the author, and reads
    // proof_show_feed_category for each card and after the loop. Over HTTP the
    // day, the author, the tag, the new category and a search that finds the
    // three were then compared with Proof 2.5.1: only the tag archive lost its
    // labels. Since 2.6.0 they are compared with Proof 2.5.2, and none differs.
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
    // With them removed, the pages are the release's again (since 2.6.0 Proof
    // 2.5.2's, with 2.6.0's changes).
    same(await matchesRelease('positions-removed', [['/', 'home-release'], ['/projects/', 'projects-release']]), { 'home-release': homeChanges, 'projects-release': projectsChanges },
      'positions-removed: the homepage and Projects are Proof 2.5.2\'s again, with 2.6.0\'s changes');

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
        same(html.includes('<h2 id="proof-project-open-to-work-heading">Open to Work</h2>'), page === 1, `${label}: Open to Work on page one only`);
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
    for (const [route, label] of [['/the-work/', 'the-work-index'], ['/work-template-fixture/', 'work-template-index']]) {
      same((await request(server, route, label)).status, 200, `${label}: HTTP 200`);
      const html = savedHtml(label);
      const section = html.match(/<section class="proof-work-browse proof-block">([\s\S]*?)<\/section>/)?.[1] ?? '';
      const cards = [...section.matchAll(/<article class="proof-route-card proof-work-browse-card proof-item proof-item--card proof-item--destination">\s*<h3 class="proof-item-title"><a class="proof-item-link" href="([^"]*)">([^<]*)<\/a><\/h3>\s*<p class="proof-work-browse-count proof-item-meta">([^<]*)<\/p>\s*(?:<p class="proof-item-description">([^<]*)<\/p>\s*)?<\/article>/g)]
        .map(([, href, name, count, description]) => ({ href, name, count, description: description ?? '' }));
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
    // is a tag archive. Since 2.6.0 each is Proof 2.5.2's, but for 2.6.0's
    // changes on the homepage, Projects and the two posts. Then the labels Jim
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
    same(await matchesRelease('labels', labelRoutes), { ...nothingApplied(labelRoutes), 'paged-post-release': ['author block'], 'series-post-release': ['author block'], 'projects-release': projectsChanges, 'home-release': homeChanges },
      'labels: the two posts, Projects and the homepage take 2.6.0\'s changes, and every other page is Proof 2.5.2\'s');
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
    // pages to link and prints nothing there, in Proof 2.5.0 to 2.6.0 (the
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
    console.log(`2.6.0 CHANGES TO PROOF ${releasedVersion}'S PAGES: ${Object.entries(reworded).map(([page, names]) => `${page} (${names.join(', ')})`).join('; ') || 'none'}. Every other page compared was Proof ${releasedVersion}'s, byte for byte.`);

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
