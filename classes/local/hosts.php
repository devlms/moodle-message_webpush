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
 * Which push services the site sends to. A subscription endpoint comes from the browser, so it is checked before it is
 * stored and again before each send: never an internal address, never plain HTTP.
 *
 * @package    message_webpush
 * @copyright  2026 DevLMS
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class hosts {
    /**
     * Push services of the major browsers: Pushpad's list (github.com/pushpad/known-push-services, production hosts)
     * and Apple's documentation (https://*.push.apple.com).
     */
    public const KNOWN = [
        'android.googleapis.com',
        'fcm.googleapis.com',
        'jmt17.google.com',
        'updates.push.services.mozilla.com',
        '*.notify.windows.com',
        '*.push.apple.com',
    ];

    /**
     * The hosts in use: the known ones plus any the administrator added.
     *
     * @return string[]
     */
    public static function list(): array {
        $extra = preg_split('/[\s,]+/', strtolower(trim((string)get_config('message_webpush', 'extrahosts'))));
        return array_values(array_unique(array_merge(self::KNOWN, array_filter($extra))));
    }

    /**
     * Whether an endpoint is an https address on a push service in the list.
     *
     * @param string $endpoint
     * @return bool
     */
    public static function allowed(string $endpoint): bool {
        $parts = parse_url($endpoint);
        if (
            !$parts || ($parts['scheme'] ?? '') !== 'https' || empty($parts['host']) || isset($parts['user']) ||
                isset($parts['pass']) || (isset($parts['port']) && (int)$parts['port'] !== 443)
        ) {
            return false;
        }
        $host = strtolower($parts['host']);
        foreach (self::list() as $rule) {
            if (str_starts_with($rule, '*.')) {
                // A wildcard covers subdomains only, never the bare domain or a look-alike suffix.
                if (str_ends_with($host, substr($rule, 1)) && strlen($host) > strlen($rule) - 1) {
                    return true;
                }
            } else if ($host === $rule) {
                return true;
            }
        }
        return false;
    }
}
