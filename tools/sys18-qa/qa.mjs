// TOR SYS-18 responsive QA — 14 จอที่มีการ์ด "วิธีใช้หน้านี้" ที่ viewport มือถือ
import { chromium } from 'playwright-core';
import fs from 'node:fs';

const BASE = 'http://localhost:18001';
const SHOT_DIR = new URL('./shots/', import.meta.url).pathname;
fs.mkdirSync(SHOT_DIR, { recursive: true });

const SCREENS = [
  ['check-in', '/check-in'],
  ['attendance', '/attendance'],
  ['leave.create', '/leave/create'],
  ['approval-inbox', '/approval-inbox'],
  ['withdraw-money.create', '/withdraw-money/create'],
  ['reserve-money.create-general', '/reserve-money/create-general'],
  ['stock-requisition', '/stock-requisition'],
  ['purchase-request', '/purchase-request'],
  ['purchase-order', '/purchase-order'],
  ['quotation', '/quotation'],
  ['spot-check', '/spot-check'],
  ['general-settings', '/general-settings'],
  ['line-budget', '/line-budget'],
  ['security-employment-contract', '/security-employment-contract'],
];

const VIEWPORTS = [
  { name: '390', width: 390, height: 844 },
  { name: '360', width: 360, height: 640 },
];

const browser = await chromium.launch();
const results = [];

async function newPage(ctxOpts, vp) {
  const ctx = await browser.newContext({ ...ctxOpts, viewport: { width: vp.width, height: vp.height } });
  return ctx;
}

// --- login once, reuse storage state ---
let ctx = await newPage({}, VIEWPORTS[0]);
let page = await ctx.newPage();
await page.goto(`${BASE}/login`, { waitUntil: 'domcontentloaded' });
await page.fill('#email', 'owner@gmail.com');
await page.fill('#password', '123456');
await Promise.all([
  page.waitForLoadState('domcontentloaded'),
  page.click('button[type=submit]'),
]);
await page.waitForTimeout(1500);
console.log('after login ->', page.url(), 'status page title:', await page.title());
await ctx.storageState({ path: './state.json' });
await ctx.close();

function push(row) { results.push(row); }

for (const vp of VIEWPORTS) {
  ctx = await newPage({ storageState: './state.json' }, vp);
  for (const [name, path] of SCREENS) {
    page = await ctx.newPage();
    const r = { vp: vp.name, screen: name, path, issues: [] };
    try {
      const resp = await page.goto(`${BASE}${path}`, { waitUntil: 'domcontentloaded', timeout: 30000 });
      r.status = resp.status();
      await page.waitForTimeout(1200); // let assets/js settle
      r.url = page.url().replace(BASE, '');
      if (r.url.replace(/\?.*$/, '') !== path) r.issues.push(`REDIRECTED to ${r.url}`);

      if (r.status >= 400 || /Whoops|500 \|/.test(await page.content())) {
        r.issues.push(`HTTP ${r.status} / error page`);
        push(r); await page.close(); continue;
      }

      // horizontal overflow at document level
      r.docScrollW = await page.evaluate(() => document.documentElement.scrollWidth);
      if (r.docScrollW > vp.width) r.issues.push(`overflow-x: scrollWidth=${r.docScrollW} > ${vp.width}`);

      // help card toggle present?
      const toggle = page.locator('button[data-bs-target="#contextual-help-body"]');
      r.cardPresent = (await toggle.count()) > 0;
      if (!r.cardPresent) { r.issues.push('no help card'); push(r); await page.close(); continue; }

      const tBox = await toggle.first().boundingBox();
      r.toggle = tBox ? { w: Math.round(tBox.width), h: Math.round(tBox.height) } : null;
      if (tBox && tBox.height < 28) r.issues.push(`toggle too small: ${Math.round(tBox.height)}px tall`);

      // position mode (must be static flow to not cover content)
      r.cardPos = await page.evaluate(() => {
        const card = document.querySelector('#contextual-help-body')?.closest('.card');
        return card ? getComputedStyle(card).position : 'n/a';
      });
      if (['fixed', 'absolute', 'sticky'].includes(r.cardPos)) r.issues.push(`card position=${r.cardPos} (may cover content)`);

      // collapsed screenshot
      await page.screenshot({ path: `${SHOT_DIR}${name}-w${vp.name}-collapsed.png` });

      // expand
      await toggle.first().click();
      await page.waitForTimeout(700);
      r.expanded = await page.evaluate(() => {
        const el = document.querySelector('#contextual-help-body');
        return { shown: el?.classList.contains('show'), h: el?.getBoundingClientRect().height ?? 0 };
      });
      if (!r.expanded.shown || r.expanded.h < 30) r.issues.push(`expand failed: ${JSON.stringify(r.expanded)}`);

      // overflow again with card open
      r.docScrollWOpen = await page.evaluate(() => document.documentElement.scrollWidth);
      if (r.docScrollWOpen > vp.width) r.issues.push(`overflow-x w/ card open: ${r.docScrollWOpen}`);

      // overlap: does the open card cover any interactive element?
      r.covered = await page.evaluate(() => {
        const body = document.querySelector('#contextual-help-body');
        if (!body) return [];
        const cr = body.getBoundingClientRect();
        if (cr.height === 0) return [];
        const pts = [...document.querySelectorAll('a.btn, button, input, select, textarea')]
          .filter(e => !body.contains(e))
          .map(e => { const b = e.getBoundingClientRect(); return { e, b }; })
          .filter(({ b }) => b.width && b.height && b.top < cr.bottom && b.bottom > cr.top && b.left < cr.right && b.right > cr.left)
          .filter(({ e, b }) => { // truly covered if its center point resolves to something inside the card
            const hit = document.elementFromPoint(b.left + b.width / 2, b.top + b.height / 2);
            return hit && body.closest('.card')?.contains(hit);
          })
          .slice(0, 8)
          .map(({ e }) => (e.tagName + '.' + (e.className || '').toString().split(' ')[0]).slice(0, 50));
        return pts;
      });
      if (r.covered.length) r.issues.push(`card covers ${r.covered.length} controls: ${r.covered.join(' | ')}`);

      await page.screenshot({ path: `${SHOT_DIR}${name}-w${vp.name}-open.png`, fullPage: false });

      // links inside card
      const hrefs = await page.evaluate(() =>
        [...document.querySelectorAll('#contextual-help-body a')].map(a => a.getAttribute('href')).filter(Boolean));
      r.links = [];
      for (const h of hrefs) {
        const url = h.startsWith('http') ? h : BASE + h;
        const s = await page.evaluate(async (u) => {
          try { const res = await fetch(u, { redirect: 'follow' }); return res.status; } catch { return -1; }
        }, url);
        r.links.push(`${h}=${s}`);
        if (s >= 400 || s === -1) r.issues.push(`link ${h} -> ${s}`);
      }

      // collapse back works
      await toggle.first().click();
      await page.waitForTimeout(600);
      r.collapsesBack = await page.evaluate(() => !document.querySelector('#contextual-help-body')?.classList.contains('show'));
      if (!r.collapsesBack) r.issues.push('does not collapse back');
    } catch (e) {
      r.issues.push('EXC: ' + e.message.split('\n')[0]);
    }
    push(r);
    await page.close();
  }
  await ctx.close();
}

await browser.close();

// report
const fmt = (r) => `${r.vp}px ${r.screen.padEnd(28)} http=${r.status} card=${r.cardPresent ? 'Y' : 'N'} pos=${r.cardPos || '-'} openH=${r.expanded?.h?.toFixed(0) || '-'} links=[${(r.links || []).join(' ')}] ${r.issues.length ? '❌ ' + r.issues.join('; ') : '✅'}`;
console.log('\n===== SYS-18 RESPONSIVE QA =====');
for (const r of results) console.log(fmt(r));
const bad = results.filter(r => r.issues.length);
console.log(`\n${results.length - bad.length}/${results.length} screens clean`);
fs.writeFileSync('./results.json', JSON.stringify(results, null, 2));
