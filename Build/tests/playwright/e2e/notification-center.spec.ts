import { test, expect } from '@playwright/test';

test('notification center is in the toolbar', async ({ page }) => {
  await page.goto('');
  const item = page.locator('.t3js-scaffold-toolbar button:has([data-notification-center-badge])');
  await expect(item).toBeVisible();
  await expect(item).toContainText('Notifications');
});
