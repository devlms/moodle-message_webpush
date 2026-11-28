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
 * Turn browser notifications on or off in the browser the user is in.
 *
 * @module     message_webpush/browsers
 * @copyright  2026 DevLMS
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {call as fetchMany} from 'core/ajax';

/**
 * Bytes of a base64url string, for applicationServerKey.
 *
 * @param {string} text
 * @returns {Uint8Array}
 */
const bytes = (text) => {
    const base64 = (text + '='.repeat((4 - text.length % 4) % 4)).replace(/-/g, '+').replace(/_/g, '/');
    return Uint8Array.from(window.atob(base64), (c) => c.charCodeAt(0));
};

/**
 * A short name for this browser, such as "Firefox on Windows", for the user's list.
 *
 * @returns {string}
 */
const label = () => {
    const agent = navigator.userAgent;
    const browser = [['Edg/', 'Edge'], ['OPR/', 'Opera'], ['SamsungBrowser', 'Samsung Internet'], ['Firefox', 'Firefox'],
        ['Chrome', 'Chrome'], ['Safari', 'Safari']].find(([needle]) => agent.includes(needle));
    const system = [['Android', 'Android'], ['iPhone', 'iPhone'], ['iPad', 'iPad'], ['Windows', 'Windows'],
        ['Mac OS X', 'macOS'], ['CrOS', 'ChromeOS'], ['Linux', 'Linux']].find(([needle]) => agent.includes(needle));
    return [browser ? browser[1] : '', system ? system[1] : ''].filter(Boolean).join(' / ');
};

/**
 * SHA-256 of a push address, as hex, to compare with what the site saved.
 *
 * @param {string} endpoint
 * @returns {Promise<string>}
 */
const hash = async(endpoint) => {
    const digest = await window.crypto.subtle.digest('SHA-256', new TextEncoder().encode(endpoint));
    return Array.from(new Uint8Array(digest), (b) => b.toString(16).padStart(2, '0')).join('');
};

/**
 * Show one state of "this browser".
 *
 * @param {HTMLElement} root
 * @param {string} state
 */
const show = (root, state) => {
    root.querySelectorAll('[data-state]').forEach((element) => {
        element.hidden = element.dataset.state !== state;
    });
};

/**
 * Set up the page.
 *
 * @param {string} publicKey the site's VAPID public key, base64url
 * @param {string} workerUrl the service worker script
 * @param {string} scope the service worker scope
 * @param {string[]} saved SHA-256 (hex) of the push addresses saved for this user
 */
export const init = async(publicKey, workerUrl, scope, saved) => {
    const root = document.querySelector('[data-region="message_webpush-this"]');
    if (!root) {
        return;
    }
    if (!window.isSecureContext) {
        show(root, 'insecure');
        return;
    }
    if (!('serviceWorker' in navigator) || !('PushManager' in window) || !('Notification' in window)) {
        show(root, 'unsupported');
        return;
    }

    let registration;
    try {
        registration = await navigator.serviceWorker.register(workerUrl, {scope});
        const current = await registration.pushManager.getSubscription();
        if (window.Notification.permission === 'denied') {
            show(root, 'denied');
        } else {
            // On only when the site has this browser for this user: the browser may still hold a subscription
            // saved for someone else, or one removed from another device.
            const mine = current && (saved || []).includes(await hash(current.endpoint));
            show(root, mine ? 'on' : 'off');
        }
    } catch (e) {
        show(root, 'failed');
        return;
    }

    root.querySelector('[data-action="turnon"]').addEventListener('click', async() => {
        try {
            // Ask from the click itself: Safari and Firefox only allow the question after a user action.
            const permission = await window.Notification.requestPermission();
            if (permission !== 'granted') {
                show(root, permission === 'denied' ? 'denied' : 'off');
                return;
            }
            // Returns the browser's existing subscription if it has one, so saving it moves it to this user.
            const subscription = await registration.pushManager.subscribe({
                userVisibleOnly: true,
                applicationServerKey: bytes(publicKey),
            });
            const json = subscription.toJSON();
            await fetchMany([{methodname: 'message_webpush_subscribe', args: {
                endpoint: json.endpoint,
                p256dh: json.keys.p256dh,
                auth: json.keys.auth,
                label: label(),
            }}])[0];
            window.location.reload();
        } catch (e) {
            show(root, 'failed');
        }
    });

    root.querySelector('[data-action="turnoff"]').addEventListener('click', async() => {
        try {
            const subscription = await registration.pushManager.getSubscription();
            if (subscription) {
                await fetchMany([{methodname: 'message_webpush_unsubscribe', args: {endpoint: subscription.endpoint}}])[0];
                await subscription.unsubscribe();
            }
            window.location.reload();
        } catch (e) {
            show(root, 'failed');
        }
    });
};
