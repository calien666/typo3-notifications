import { readFileSync } from 'node:fs';
import { type APIRequestContext, expect } from '@playwright/test';
import config from '../config';

export interface NotificationData {
  /** Usernames of the recipients */
  users: string[];
  title: string;
  message?: string;
  severity?: 'notice' | 'info' | 'ok' | 'warning' | 'error';
  action?: string;
  key?: string;
}

/**
 * Talks to the endpoints of the package calien/notifications-test-helper in the test instance.
 */
export class NotificationsHelper {
  constructor(private readonly request: APIRequestContext) {}

  async send(notification: NotificationData): Promise<string[]> {
    const response = await this.post('send', notification);
    return (await response.json()).uuids;
  }

  async reset(): Promise<void> {
    await this.post('reset', {});
  }

  private async post(endpoint: string, data: object) {
    const response = await this.request.post(`${config.baseUrl}notifications-test-helper/${endpoint}`, {
      data,
      headers: {
        'X-Notifications-Test-Helper-Secret': readFileSync(process.env.PLAYWRIGHT_HELPER_SECRET_FILE ?? '', 'utf8').trim(),
      },
    });
    expect(response.ok()).toBeTruthy();
    return response;
  }
}
