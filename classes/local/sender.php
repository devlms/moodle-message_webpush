<?php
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

namespace message_webpush\local;

use stdClass;

/**
 * Sends one encrypted push message to one browser's push service (RFC 8030 section 5).
 *
 * @package    message_webpush
 * @copyright  2026 DevLMS
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class sender {
    /** @var int Seconds the push service keeps a message for a browser that is offline. */
    public const TTL = DAYSECS;

    /** @var int RFC 8291 section 4: 4096 bytes of body leave 3993 for the message. */
    public const MAX_PLAINTEXT = 3993;

    /**
     * Send one message.
     *
     * @param stdClass $sub subscription row
     * @param string $plaintext the JSON payload, at most MAX_PLAINTEXT bytes
     * @param array $keys the site's VAPID keys
     * @return int the push service's HTTP status, or 0 when it could not be reached or the address is not allowed
     */
    public static function send(stdClass $sub, string $plaintext, array $keys): int {
        // Checked again here: the list may have changed since the browser was saved.
        if (!hosts::allowed($sub->endpoint)) {
            debugging('webpush: browser ' . $sub->id . ' is on a push service that is no longer allowed', DEBUG_DEVELOPER);
            return 0;
        }
        try {
            $body = crypto::encrypt($plaintext, crypto::b64u_decode($sub->p256dh), crypto::b64u_decode($sub->auth));
            $response = \core\di::get(\core\http_client::class)->post($sub->endpoint, [
                'headers' => [
                    'Content-Type' => 'application/octet-stream',
                    'Content-Encoding' => 'aes128gcm',
                    'TTL' => (string)self::TTL,
                    'Urgency' => 'normal',
                    'Authorization' => crypto::vapid($sub->endpoint, $keys['public'], $keys['private'], self::subject(), time()),
                ],
                'body' => $body,
                'timeout' => 5,
                'connect_timeout' => 3,
                'http_errors' => false,
                'allow_redirects' => false,
            ]);
        } catch (\Throwable $e) {
            // Network errors quote the address, which is a secret capability URL: report the browser by id only.
            debugging(
                'webpush: could not reach the push service for browser ' . $sub->id . ' (' . get_class($e) . ')',
                DEBUG_DEVELOPER
            );
            return 0;
        }
        return $response->getStatusCode();
    }

    /**
     * The contact push services see in the VAPID token: the site address (RFC 8292 section 2.1).
     *
     * @return string
     */
    public static function subject(): string {
        global $CFG;
        return $CFG->wwwroot;
    }
}
