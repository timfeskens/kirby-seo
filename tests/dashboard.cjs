const {chromium} = require('@playwright/test');
const fs = require('node:fs');
const path = require('node:path');
const os = require('node:os');
const net = require('node:net');
const assert = require('node:assert/strict');
const {spawn} = require('node:child_process');

(async () => {
  const root = path.resolve(__dirname, '..');
  const temporary = fs.mkdtempSync(path.join(os.tmpdir(), 'seo-dashboard-'));
  const socket = net.createServer();
  await new Promise(resolve => socket.listen(0, '127.0.0.1', resolve));
  const port = socket.address().port;
  await new Promise(resolve => socket.close(resolve));
  const php = spawn('php', ['-S', `127.0.0.1:${port}`, path.join(root, 'tests/dashboard-router.php')], {cwd: root, env: {...process.env, SEO_DASHBOARD_ROOT: temporary}});
  let logs = '';
  php.stderr.on('data', chunk => {logs += chunk;});
  const browser = await chromium.launch();
  const page = await browser.newPage({viewport: {width: 1440, height: 1000}});
  const errors = [];
  page.on('pageerror', error => errors.push(error.message));
  try {
    await new Promise((resolve, reject) => {
      if (logs.includes('Development Server')) return resolve();
      php.stderr.on('data', chunk => {if (chunk.toString().includes('Development Server')) resolve();});
      php.on('error', reject);
      php.on('exit', code => reject(new Error(`PHP exited ${code}: ${logs}`)));
    });
    const base = `http://127.0.0.1:${port}`;
    await page.goto(`${base}/panel/seo`);
    await page.getByRole('heading', {name: 'Globale SEO-instellingen', exact: true}).waitFor();
    assert.equal(await page.locator('textarea[name="metadescription"]').inputValue(), 'Existing global description');
    const imageField = page.locator('.k-field-name-ogimage');
    await imageField.getByText('original.png', {exact: true}).waitFor();
    await imageField.getByRole('button', {name: 'Selecteren', exact: true}).click();
    const picker = page.locator('.k-dialog');
    await picker.getByText('replacement.png', {exact: true}).click();
    await picker.getByRole('button', {name: 'Oke', exact: true}).click();
    await imageField.getByText('replacement.png', {exact: true}).waitFor();
    await page.getByRole('region', {name: 'Google', exact: true}).waitFor();
    await page.locator('textarea[name="metadescription"]').fill('Updated in sidebar');
    await page.getByRole('region', {name: 'Google', exact: true}).getByText('Updated in sidebar', {exact: true}).waitFor();
    const save = page.getByRole('button', {name: 'Instellingen opslaan', exact: true});
    const unsaved = page.getByRole('status').filter({hasText: 'Niet-opgeslagen wijzigingen'});
    await unsaved.waitFor();
    assert.equal(await save.getAttribute('data-variant'), 'filled');
    assert.equal(await save.getAttribute('data-theme'), 'positive');
    for (const width of [1440, 390, 375]) {
      await page.setViewportSize({width, height: 1000});
      const settings = await page.locator('.seo-settings-column').first().boundingBox();
      const previews = await page.locator('.seo-settings-previews').boundingBox();
      if (width === 1440) {
        assert.ok(previews.x > settings.x + settings.width, 'Previews in right column');
        const title = await page.getByRole('heading', {name: 'Globale SEO-instellingen', exact: true}).boundingBox();
        const button = await save.boundingBox();
        assert.ok(button.y < title.y + title.height && button.y + button.height > title.y, 'Save shares the title row');
      } else {
        assert.ok(previews.y > settings.y + settings.height, 'Columns stack on narrow screens');
      }
      assert.equal(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth), true);
      await page.evaluate(() => window.scrollTo(0, 600));
      const header = await page.locator('.seo-settings-header').boundingBox();
      assert.ok(header.y >= 0 && header.y < 100, 'Header remains sticky');
      if (process.env.SEO_SCREENSHOTS) {
        fs.mkdirSync(process.env.SEO_SCREENSHOTS, {recursive: true});
        await page.screenshot({path: path.join(process.env.SEO_SCREENSHOTS, `seo-settings-sticky-${width}.png`)});
      }
      await page.evaluate(() => window.scrollTo(0, 0));
      if (process.env.SEO_SCREENSHOTS) await page.screenshot({path: path.join(process.env.SEO_SCREENSHOTS, `seo-settings-${width}.png`), fullPage: true});
    }
    await page.setViewportSize({width: 1440, height: 1000});
    await save.click();
    await unsaved.waitFor({state: 'detached'});
    assert.equal(await save.getAttribute('aria-disabled'), 'true');
    assert.equal(await page.getByText('SEO-instellingen opgeslagen.', {exact: true}).count(), 0, 'No saved banner');
    await page.reload();
    assert.equal(await page.locator('textarea[name="metadescription"]').inputValue(), 'Updated in sidebar');
    await imageField.getByText('replacement.png', {exact: true}).waitFor();
    const arbitrary = await page.evaluate(async () => await window.panel.api.patch('seo/global', {content: {metadescription: 'Updated in sidebar', email: 'attacker@example.test', title: 'Changed'}}));
    assert.match(fs.readFileSync(path.join(temporary, 'content/site.txt'), 'utf8'), /keep@example.test/, 'Non-SEO content preserved');
    assert.doesNotMatch(fs.readFileSync(path.join(temporary, 'content/site.txt'), 'utf8'), /attacker@example.test|Title: Changed/, 'Save endpoint ignores non-SEO keys');
    const searchConsole = page.getByRole('link', {name: 'Google Search Console', exact: true});
    assert.equal(await searchConsole.count(), 0, 'Unconfigured Search Console is absent from the sidebar');
    await page.goto(`${base}/panel/search-console`);
    await page.getByRole('status').filter({hasText: 'automatisch beschikbaar'}).waitFor();
    assert.equal(await page.getByRole('button', {name: 'Vernieuwen', exact: true}).count(), 1);
    assert.equal(await page.getByRole('button', {name: 'Ontkoppelen', exact: true}).count(), 0);
    assert.equal(await page.getByRole('link', {name: 'Open in Google Search Console', exact: true}).getAttribute('data-variant'), 'filled');
    assert.equal(await page.getByRole('link', {name: 'Verkeer (deprecated)', exact: true}).count(), 0, 'No traffic dependency');
    await page.request.get(`${base}/fixture/connect`);
    await page.goto(`${base}/panel/seo`);
    await searchConsole.click();
    await page.getByRole('heading', {name: 'Zoekopdrachten', exact: true}).waitFor();
    assert.equal(await page.getByRole('button', {name: 'Vernieuwen', exact: true}).getAttribute('data-variant'), 'filled');
    assert.equal(await page.getByRole('button', {name: 'Ontkoppelen', exact: true}).getAttribute('data-theme'), 'negative');
    assert.equal(await page.locator('.traffic-chart svg').count(), 4);
    assert.equal(await page.evaluate(() => window.pwned), undefined);
    for (const days of [7, 90, 30]) {
      await page.getByRole('link', {name: `Laatste ${days} dagen`, exact: true}).click();
      await page.waitForURL(`**/panel/search-console/${days}`);
      assert.equal(await page.getByRole('region', {name: 'Per dag', exact: true}).locator('tbody tr').count(), days);
    }
    for (const width of [1440, 390, 375]) {
      await page.setViewportSize({width, height: 1000});
      assert.equal(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth), true);
      for (const title of ['Zoekopdrachten', 'Pagina’s', 'Landen', 'Apparaten', 'Per dag']) {
        const region = page.getByRole('region', {name: title, exact: true});
        await region.evaluate(el => {el.scrollLeft = el.scrollWidth;});
        assert.equal(await region.locator('tbody td').last().innerText(), '3,2');
        await region.evaluate(el => {el.scrollLeft = 0;});
      }
      if (process.env.SEO_SCREENSHOTS) {
        fs.mkdirSync(process.env.SEO_SCREENSHOTS, {recursive: true});
        await page.screenshot({path: path.join(process.env.SEO_SCREENSHOTS, `seo-traffic-${width}.png`), fullPage: true});
      }
    }
    assert.equal(await page.getByRole('button', {name: 'Property kiezen', exact: true}).count(), 0);
    assert.equal(await page.getByRole('link', {name: 'Open in Google Search Console', exact: true}).getAttribute('href'), 'https://search.google.com/search-console?resource_id=sc-domain%3Aexample.test');
    await page.getByRole('heading', {name: 'Zoekopdrachten', exact: true}).waitFor();
    await page.request.get(`${base}/fixture/error`);
    await page.reload();
    await page.getByRole('status').filter({hasText: 'Google API-limiet'}).waitFor();
    await Promise.all([
      page.waitForNavigation({waitUntil: 'load'}),
      page.getByRole('button', {name: 'Ontkoppelen', exact: true}).click(),
    ]);
    await page.getByRole('button', {name: 'Koppelen met Google', exact: true}).waitFor();
    assert.equal(await page.getByRole('button', {name: 'Vernieuwen', exact: true}).count(), 1);
    assert.equal(await page.getByRole('button', {name: 'Ontkoppelen', exact: true}).count(), 0);
    assert.equal(await page.getByRole('button', {name: 'Koppelen met Google', exact: true}).getAttribute('data-variant'), 'filled');
    if (process.env.SEO_SCREENSHOTS) await page.screenshot({path: path.join(process.env.SEO_SCREENSHOTS, 'seo-traffic-disconnected.png'), fullPage: true});
    await page.setViewportSize({width: 1440, height: 1000});
    await page.goto(`${base}/panel/seo`);
    await searchConsole.click();
    let authorization;
    await page.route('https://accounts.google.com/**', route => {authorization = route.request().url(); return route.fulfill({body: 'Fictional OAuth'});});
    await page.getByRole('button', {name: 'Koppelen met Google', exact: true}).click();
    await page.waitForURL('https://accounts.google.com/**');
    assert.equal(new URL(authorization).searchParams.get('scope'), 'https://www.googleapis.com/auth/webmasters.readonly');
    assert.deepEqual(errors, []);
    console.log('Sidebar SEO editor and standalone Search Console dashboard passed at 1440/390/375px.');
  } catch (error) {
    console.error(await page.locator('body').innerText());
    console.error(logs);
    throw error;
  } finally {
    await browser.close();
    php.kill();
    await new Promise(resolve => php.exitCode !== null ? resolve() : php.once('exit', resolve));
    fs.rmSync(temporary, {recursive: true, force: true});
    fs.rmSync(temporary + '-google.json', {force: true});
  }
})().catch(error => {console.error(error); process.exitCode = 1;});
