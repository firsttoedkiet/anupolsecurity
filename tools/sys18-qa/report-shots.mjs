import { chromium } from 'playwright-core';
const OUT = '/Users/bukton/develop/anupolsecurity/tools/tor-sys-report/shots/';
const BASE = 'http://localhost:18001';
const browser = await chromium.launch();
const ctx = await browser.newContext({ storageState: '/tmp/state-width.json', viewport: { width: 1440, height: 1000 } });
const page = await ctx.newPage();
let resp = await page.goto(`${BASE}/general-settings`, { waitUntil: 'domcontentloaded', timeout: 30000 });
await page.waitForTimeout(1000);
if (page.url().includes('/login')) {
  await page.fill('#email', 'owner@gmail.com');
  await page.fill('#password', '123456');
  await Promise.all([page.waitForLoadState('domcontentloaded'), page.click('button[type=submit]')]);
  await page.waitForTimeout(1200);
  await page.goto(`${BASE}/general-settings`, { waitUntil: 'domcontentloaded' });
  await page.waitForTimeout(1000);
}
await page.screenshot({ path: OUT + 'general-settings.jpg', type: 'jpeg', quality: 82, fullPage: true });
// การ์ดวันหยุด (header มี "วันหยุด")
const card = page.locator('.card', { has: page.locator('h5', { hasText: /วันหยุด|Holidays/ }) }).first();
await card.scrollIntoViewIfNeeded();
await page.waitForTimeout(400);
await card.screenshot({ path: OUT + 'holiday-card.jpg', type: 'jpeg', quality: 85 });
console.log('shots written');
await browser.close();
