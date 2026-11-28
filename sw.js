// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * Service worker for message_webpush: shows each push as a notification and tells the site it was shown.
 *
 * Plain script, not an AMD module: browsers load service workers directly.
 *
 * @copyright  2026 DevLMS
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/* eslint-env serviceworker */

self.addEventListener('push', (event) => {
    let data = {};
    try {
        data = event.data ? event.data.json() : {};
    } catch (e) {
        data = {};
    }
    // Always show something: browsers (Safari first) take the permission back from sites whose pushes show nothing.
    const shown = self.registration.showNotification(data.title || self.location.hostname, {
        body: data.body || '',
        lang: data.lang || '',
        dir: data.dir === 'rtl' ? 'rtl' : 'ltr',
        data: {url: data.url || ''},
    });
    const confirm = shown.then(() => {
        if (typeof data.ack === 'string' && data.ack.startsWith(self.location.origin + '/')) {
            return fetch(data.ack, {method: 'POST', credentials: 'omit', keepalive: true}).catch(() => null);
        }
        return null;
    });
    event.waitUntil(confirm);
});

self.addEventListener('notificationclick', (event) => {
    event.notification.close();
    const url = event.notification.data && event.notification.data.url;
    if (!url) {
        return;
    }
    let target;
    try {
        target = new URL(url, self.location.origin);
    } catch (e) {
        return;
    }
    // Open pages of this site only.
    if (target.origin !== self.location.origin) {
        return;
    }
    event.waitUntil(self.clients.matchAll({type: 'window', includeUncontrolled: true}).then((windows) => {
        const open = windows.find((client) => client.url === target.href && 'focus' in client);
        return open ? open.focus() : self.clients.openWindow(target.href);
    }));
});
