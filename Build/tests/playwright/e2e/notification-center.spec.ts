import { test, expect, type Page } from '@playwright/test';
import { NotificationsHelper } from '../helper/notifications';

// The administrator created by "typo3 setup" in Build/Scripts/setupAcceptanceComposer.sh
const admin = 'admin';

const toolbarItem = (page: Page) => page.locator('.t3js-scaffold-toolbar button:has([data-notification-center-badge])');
const badge = (page: Page) => page.locator('[data-notification-center-badge]');
const center = (page: Page) => page.locator('calien-notification-center');
const entry = (page: Page, title: string) => center(page).locator('li[data-notification-uuid]', { hasText: title });

test.describe('notification center', () => {
  let notifications: NotificationsHelper;

  test.beforeEach(async ({ request }) => {
    notifications = new NotificationsHelper(request);
    await notifications.reset();
  });

  test('is in the toolbar', async ({ page }) => {
    await page.goto('');

    await expect(toolbarItem(page)).toBeVisible();
    await expect(toolbarItem(page)).toContainText('Notifications');
    await expect(badge(page)).toBeHidden();
  });

  test('announces a new notification with a toast, once', async ({ page }) => {
    await notifications.send({ users: [admin], title: 'Import finished', message: '120 records', severity: 'ok' });

    await page.goto('');
    const toast = page.locator('typo3-notification-message', { hasText: 'Import finished' });
    await expect(toast).toBeVisible();
    await expect(toast).toContainText('120 records');

    await page.reload();
    await expect(toolbarItem(page)).toBeVisible();
    await expect(page.locator('typo3-notification-message', { hasText: 'Import finished' })).toHaveCount(0);
  });

  test('shows the unread count with a text alternative', async ({ page }) => {
    await notifications.send({ users: [admin], title: 'First' });
    await notifications.send({ users: [admin], title: 'Second' });

    await page.goto('');

    await expect(badge(page)).toHaveText('2');
    await expect(page.locator('[data-notification-center-badge-label]')).toHaveText('2 unread notifications');
  });

  test('lists the notifications, marks them read and deletes them', async ({ page }) => {
    await notifications.send({ users: [admin], title: 'First', severity: 'warning' });
    await notifications.send({ users: [admin], title: 'Second' });
    await page.goto('');

    await toolbarItem(page).click();
    await expect(entry(page, 'First')).toBeVisible();
    await expect(entry(page, 'Second')).toBeVisible();
    await expect(entry(page, 'First')).toContainText('Warning:');
    await expect(entry(page, 'First').locator('[data-notification-unread]')).toHaveText('Unread');

    await entry(page, 'First').getByRole('button', { name: 'Mark as read' }).click();
    await expect(badge(page)).toHaveText('1');
    await expect(entry(page, 'First').locator('[data-notification-unread]')).toHaveCount(0);

    await entry(page, 'First').getByRole('button', { name: 'Mark as unread' }).click();
    await expect(badge(page)).toHaveText('2');

    await center(page).getByRole('button', { name: 'Mark all as read' }).click();
    await expect(badge(page)).toBeHidden();

    await entry(page, 'Second').getByRole('button', { name: 'Delete' }).click();
    await expect(entry(page, 'Second')).toHaveCount(0);

    await center(page).getByRole('button', { name: 'Delete read' }).click();
    await expect(center(page).locator('[data-notification-center-empty]')).toHaveText('No notifications');
  });

  test('sets the title apart from the message, read or unread', async ({ page }) => {
    await notifications.send({ users: [admin], title: 'Import finished', message: 'All records were created.' });
    await page.goto('');
    await toolbarItem(page).click();

    const fontWeight = (text: string) => entry(page, 'Import finished').getByText(text, { exact: true })
      .evaluate((element) => Number.parseInt(getComputedStyle(element).fontWeight, 10));
    expect(await fontWeight('Import finished')).toBeGreaterThan(await fontWeight('All records were created.'));

    await entry(page, 'Import finished').getByRole('button', { name: 'Mark as read' }).click();
    await expect(entry(page, 'Import finished').locator('[data-notification-unread]')).toHaveCount(0);
    expect(await fontWeight('Import finished')).toBeGreaterThan(await fontWeight('All records were created.'));
  });

  test('opens the action in the content area and marks the notification read', async ({ page }) => {
    await notifications.send({ users: [admin], title: 'Task failed', action: 'scheduler' });
    await page.goto('');

    await toolbarItem(page).click();
    await entry(page, 'Task failed').getByRole('link', { name: 'Open' }).click();

    await expect(page.frameLocator('#typo3-contentIframe').locator('body')).toContainText('Scheduler');
    await expect(badge(page)).toBeHidden();
  });

  test('shows content as text, not as markup', async ({ page }) => {
    await notifications.send({ users: [admin], title: '<img src=x onerror="window.injected=1">' });
    await page.goto('');

    await toolbarItem(page).click();

    await expect(entry(page, '<img src=x')).toBeVisible();
    expect(await page.evaluate(() => (window as unknown as { injected?: number }).injected)).toBeUndefined();
  });

  test('picks up notifications sent while the backend is open', async ({ page }) => {
    await page.clock.install();
    await page.goto('');
    await expect(toolbarItem(page)).toBeVisible();

    await notifications.send({ users: [admin], title: 'From the command line' });
    await page.clock.fastForward('05:01');

    await expect(badge(page)).toHaveText('1');
  });

  test('merges repeated notifications with the same key', async ({ page }) => {
    for (let i = 0; i < 3; i++) {
      await notifications.send({ users: [admin], title: 'API unreachable', key: 'tests.api' });
    }
    await page.goto('');

    await toolbarItem(page).click();

    await expect(center(page).locator('li[data-notification-uuid]')).toHaveCount(1);
    await expect(entry(page, 'API unreachable')).toContainText('3 times');
  });
});
