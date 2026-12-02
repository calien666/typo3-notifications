/*
 * This file is part of the package calien/notifications.
 *
 * For the full copyright and license information, please read the
 * LICENSE file that was distributed with this source code.
 */
var __decorate = (this && this.__decorate) || function (decorators, target, key, desc) {
    var c = arguments.length, r = c < 3 ? target : desc === null ? desc = Object.getOwnPropertyDescriptor(target, key) : desc, d;
    if (typeof Reflect === "object" && typeof Reflect.decorate === "function") r = Reflect.decorate(decorators, target, key, desc);
    else for (var i = decorators.length - 1; i >= 0; i--) if (d = decorators[i]) r = (c < 3 ? d(r) : c > 3 ? d(target, key, r) : d(target, key)) || r;
    return c > 3 && r && Object.defineProperty(target, key, r), r;
};
import { html, LitElement, nothing } from 'lit';
import { customElement, property, state } from 'lit/decorators.js';
import AjaxRequest from '@typo3/core/ajax/ajax-request.js';
import Viewport from '@typo3/backend/viewport.js';
import labels from '~labels/notifications.messages';
export const UPDATE_EVENT = 'typo3:notification-center:update';
const severityClasses = {
    notice: 'notice',
    info: 'info',
    ok: 'success',
    warning: 'warning',
    error: 'danger',
};
/**
 * The dropdown of the notification center: lists the notifications of the backend user, lets the user mark and
 * delete them, and keeps the unread count of the toolbar item current.
 */
let NotificationCenterElement = class NotificationCenterElement extends LitElement {
    constructor() {
        super(...arguments);
        this.refreshInterval = 300;
        this.notifications = [];
        this.next = null;
        this.loaded = false;
        this.loading = false;
        this.timer = null;
        this.dropdownMenu = null;
        this.onUpdate = () => {
            void (this.loaded ? this.load() : this.refreshCount());
        };
        this.onToggle = (event) => {
            if (event.newState === 'open') {
                void this.load();
            }
        };
    }
    connectedCallback() {
        super.connectedCallback();
        document.addEventListener(UPDATE_EVENT, this.onUpdate);
        // The toolbar dropdown is a native popover
        this.dropdownMenu = this.closest('[popover]');
        this.dropdownMenu?.addEventListener('toggle', this.onToggle);
        this.timer = window.setInterval(this.onUpdate, Math.max(this.refreshInterval, 30) * 1000);
    }
    disconnectedCallback() {
        document.removeEventListener(UPDATE_EVENT, this.onUpdate);
        this.dropdownMenu?.removeEventListener('toggle', this.onToggle);
        if (this.timer !== null) {
            window.clearInterval(this.timer);
        }
        super.disconnectedCallback();
    }
    createRenderRoot() {
        // The dropdown uses the styles of the backend toolbar
        return this;
    }
    render() {
        return html `
      <div class="dropdown-header d-flex align-items-center gap-2">
        <h3 class="dropdown-headline flex-grow-1 m-0">${labels.get('center.title')}</h3>
        <button type="button" class="btn btn-sm btn-default" @click=${() => this.post('notifications_mark', { all: '1' })}>
          ${labels.get('center.markAllRead')}
        </button>
        <button type="button" class="btn btn-sm btn-default" @click=${() => this.post('notifications_delete', { read: '1' })}>
          ${labels.get('center.deleteRead')}
        </button>
      </div>
      <hr class="dropdown-divider" aria-hidden="true">
      ${this.renderList()}
    `;
    }
    renderList() {
        if (!this.loaded) {
            return nothing;
        }
        if (this.notifications.length === 0) {
            return html `<p class="dropdown-item-text text-body-secondary" data-notification-center-empty>${labels.get('center.empty')}</p>`;
        }
        return html `
      <ul class="list-unstyled m-0" data-notification-center-list>
        ${this.notifications.map((notification) => this.renderNotification(notification))}
      </ul>
      ${this.next === null ? nothing : html `
        <div class="dropdown-item-text text-center">
          <button type="button" class="btn btn-sm btn-link" ?disabled=${this.loading} @click=${() => this.load(this.next)}>
            ${labels.get('center.loadMore')}
          </button>
        </div>
      `}
    `;
    }
    renderNotification(notification) {
        const occurred = new Intl.DateTimeFormat(document.documentElement.lang || undefined, {
            dateStyle: 'short',
            timeStyle: 'short',
        }).format(notification.occurred * 1000);
        return html `
      <li class="dropdown-item-text border-start border-4 border-${severityClasses[notification.severity]} mb-1"
          data-notification-uuid=${notification.uuid}
          data-notification-read=${notification.read ? '1' : '0'}>
        <div class="d-flex align-items-start gap-2">
          <div class="flex-grow-1">
            <span class="visually-hidden">${labels.get('severity.' + notification.severity)}:</span>
            ${notification.read ? nothing : html `<span class="badge text-bg-primary me-1" data-notification-unread>${labels.get('item.unread')}</span>`}
            <strong class=${notification.read ? 'fw-normal' : ''}>${notification.title}</strong>
            ${notification.message === '' ? nothing : html `<div>${notification.message}</div>`}
            <small class="text-body-secondary">
              ${notification.occurrences > 1
            ? labels.get('item.occurredRepeatedly', [notification.occurrences, occurred])
            : occurred}
            </small>
            ${notification.action === null ? nothing : html `
              <div>
                <a href=${notification.action.href} @click=${(event) => this.open(event, notification)}>
                  ${notification.action.label}
                </a>
              </div>
            `}
          </div>
          <div class="btn-group btn-group-sm">
            <button type="button" class="btn btn-default"
                    @click=${() => this.post('notifications_mark', { uuid: notification.uuid, read: notification.read ? '0' : '1' })}>
              ${labels.get(notification.read ? 'item.markUnread' : 'item.markRead')}
            </button>
            <button type="button" class="btn btn-default" @click=${() => this.post('notifications_delete', { uuid: notification.uuid })}>
              ${labels.get('item.delete')}
            </button>
          </div>
        </div>
      </li>
    `;
    }
    open(event, notification) {
        if (notification.action === null || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey) {
            return;
        }
        event.preventDefault();
        const href = notification.action.href;
        void this.post('notifications_mark', { uuid: notification.uuid, read: '1' })
            .then(() => Viewport.ContentContainer.setUrl(href));
    }
    async load(cursor = null) {
        this.loading = true;
        try {
            let request = new AjaxRequest(window.TYPO3.settings.ajaxUrls.notifications_list);
            if (cursor !== null) {
                request = request.withQueryArguments({ cursor });
            }
            const data = await (await request.get()).resolve();
            this.notifications = cursor === null ? data.notifications : [...this.notifications, ...data.notifications];
            this.next = data.next;
            this.loaded = true;
            this.updateBadge(data.unread);
        }
        finally {
            this.loading = false;
        }
    }
    async refreshCount() {
        const response = await new AjaxRequest(window.TYPO3.settings.ajaxUrls.notifications_count).get();
        this.updateBadge((await response.resolve()).unread);
    }
    async post(route, data) {
        const response = await new AjaxRequest(window.TYPO3.settings.ajaxUrls[route]).post(data);
        this.updateBadge((await response.resolve()).unread);
        await this.load();
    }
    updateBadge(unread) {
        const badge = document.querySelector('[data-notification-center-badge]');
        if (badge !== null) {
            badge.textContent = String(unread);
            badge.classList.toggle('hidden', unread === 0);
        }
        const label = document.querySelector('[data-notification-center-badge-label]');
        if (label !== null) {
            label.textContent = labels.get('center.unread', [unread]);
        }
    }
};
__decorate([
    property({ type: Number, attribute: 'refresh-interval' })
], NotificationCenterElement.prototype, "refreshInterval", void 0);
__decorate([
    state()
], NotificationCenterElement.prototype, "notifications", void 0);
__decorate([
    state()
], NotificationCenterElement.prototype, "next", void 0);
__decorate([
    state()
], NotificationCenterElement.prototype, "loaded", void 0);
__decorate([
    state()
], NotificationCenterElement.prototype, "loading", void 0);
NotificationCenterElement = __decorate([
    customElement('calien-notification-center')
], NotificationCenterElement);
export { NotificationCenterElement };
