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

/**
 * The site's VAPID key pair (RFC 8292), made once and kept in the plugin config.
 *
 * @package    message_webpush
 * @copyright  2026 DevLMS
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class keys {
    /**
     * The key pair, made on first use.
     *
     * @return array|null ['public' => 65 raw bytes, 'private' => PEM], or null when PHP OpenSSL cannot make P-256 keys
     */
    public static function get(): ?array {
        $public = (string)get_config('message_webpush', 'vapidpublic');
        $private = (string)get_config('message_webpush', 'vapidprivate');
        if ($public !== '' && $private !== '') {
            return ['public' => crypto::b64u_decode($public), 'private' => $private];
        }
        $keys = crypto::generate_keys();
        if ($keys === null) {
            return null;
        }
        set_config('vapidpublic', crypto::b64u_encode($keys['public']), 'message_webpush');
        set_config('vapidprivate', $keys['private'], 'message_webpush');
        return $keys;
    }

    /**
     * The public key as browsers want it for applicationServerKey.
     *
     * @return string base64url, or '' when there are no keys
     */
    public static function public_b64u(): string {
        $keys = self::get();
        return $keys ? crypto::b64u_encode($keys['public']) : '';
    }
}
