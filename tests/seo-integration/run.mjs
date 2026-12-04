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
async function start(themePath) {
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
  const server = await start(theme);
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

    // A search without results offers the 404 page's search form and recovery routes.
    same((await request(server, '/proof-missing-fixture/', 'not-found')).status, 404, 'Unknown address: HTTP 404');
    const noMatch = await request(server, '/?s=proof-no-match-fixture', 'search-no-results');
    same(noMatch.status, 200, 'Search without results: HTTP 200');
    same(noMatch.ids, [], 'Search without results: no articles');
    check(savedHtml('search-no-results').includes('Nothing matched your search.'), 'Search without results: message');
    const routes = label => savedHtml(label).match(/<section class="proof-block">\s*<div class="proof-section-heading">\s*<h2>Get Back on Track<\/h2>[\s\S]*?<\/section>/)?.[0];
    const routeLinks = [...(routes('not-found') ?? '').matchAll(/<h3><a href="([^"]+)">([^<]+)<\/a><\/h3>/g)].map(([, href, text]) => [text, href]);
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
        same((html.match(/class="proof-project-card"/g) || []).length, page === 1 ? 4 : 0, `${label}: curated cards`);
        same(html.includes('id="proof-project-cards-heading"'), page === 1, `${label}: curated section`);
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

    // 2.1.0: The Work's "Browse all writing" index. Its categories are added last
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
      const cards = [...section.matchAll(/<article class="proof-route-card proof-work-browse-card">\s*<h3><a href="([^"]*)">([^<]*)<\/a><\/h3>\s*<p class="proof-work-browse-count">([^<]*)<\/p>\s*(?:<p>([^<]*)<\/p>\s*)?<\/article>/g)]
        .map(([, href, name, count, description]) => ({ href, name, count, description: description ?? '' }));
      same((section.match(/<h2>Browse all writing<\/h2>/g) || []).length, 1, `${label}: one Browse all writing heading`);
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
