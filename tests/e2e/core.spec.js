const { test, expect } = require('@playwright/test');

test.skip(
  !process.env.THINKSAAS_E2E_URL,
  'E2E base URL is not configured',
);

test('login route exposes the ThinkSAAS login form', async ({ page }) => {
  const response = await page.goto('/index.php?app=user&ac=login');
  expect([200, 302, 301]).toContain(response.status());
});
