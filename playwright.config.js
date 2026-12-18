const { defineConfig } = require('@playwright/test');

module.exports = defineConfig({
  testDir: './tests/e2e',
  timeout: 30000,
  use: {
    baseURL: process.env.THINKSAAS_E2E_URL || 'http://127.0.0.1:18081',
    trace: 'retain-on-failure',
  },
  reporter: 'list',
});
