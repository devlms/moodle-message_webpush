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
 * The browsers in which users turned on notifications.
 *
 * @package    message_webpush
 * @copyright  2026 DevLMS
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class subscriptions {
    /** @var string Table name. */
    public const TABLE = 'message_webpush_subs';

    /** @var int Browsers kept per person; the oldest go first. Each send waits on every one of them. */
    public const MAX_PER_USER = 10;

    /**
     * Save a browser for a user. One browser has one row: turning it on again, even as someone else (a shared
     * computer), moves the row to the new person with a new confirmation token.
     *
     * @param int $userid
     * @param string $endpoint from PushSubscription.endpoint
     * @param string $p256dh from getKey('p256dh'), base64url
     * @param string $auth from getKey('auth'), base64url
     * @param string $label browser and system, shown in the user's list
     * @return stdClass the row
     * @throws \invalid_parameter_exception when the address or keys are not a real push subscription
     */
    public static function add(int $userid, string $endpoint, string $p256dh, string $auth, string $label): stdClass {
        global $DB;
        $public = crypto::b64u_decode($p256dh);
        if (
            !hosts::allowed($endpoint) || strlen($public) !== 65 || $public[0] !== "\x04" ||
                strlen(crypto::b64u_decode($auth)) !== 16 || strlen($endpoint) > 2048
        ) {
            throw new \invalid_parameter_exception('Not a push subscription from a known push service');
        }
        $now = time();
        $row = (object)[
            'userid' => $userid,
            'endpoint' => $endpoint,
            'endpointhash' => hash('sha256', $endpoint),
            'p256dh' => crypto::b64u_encode($public),
            'auth' => $auth,
            'acktoken' => random_string(32),
            'label' => \core_text::substr(trim(clean_param($label, PARAM_NOTAGS)), 0, 100),
            'timecreated' => $now,
            'timeacked' => 0,
            'pendingsince' => 0,
        ];
        if ($existing = $DB->get_record(self::TABLE, ['endpointhash' => $row->endpointhash])) {
            $row->id = (int)$existing->id;
            $DB->update_record(self::TABLE, $row);
        } else {
            $row->id = (int)$DB->insert_record(self::TABLE, $row);
        }

        $all = $DB->get_records(self::TABLE, ['userid' => $userid], 'timecreated DESC, id DESC', 'id');
        foreach (array_slice(array_keys($all), self::MAX_PER_USER) as $old) {
            $DB->delete_records(self::TABLE, ['id' => $old]);
        }
        return $row;
    }

    /**
     * A user's browsers, newest first.
     *
     * @param int $userid
     * @return stdClass[]
     */
    public static function for_user(int $userid): array {
        global $DB;
        return array_values($DB->get_records(self::TABLE, ['userid' => $userid], 'timecreated DESC, id DESC'));
    }

    /**
     * Remove one of a user's own browsers.
     *
     * @param int $userid
     * @param int $id
     * @return bool whether a row was removed
     */
    public static function remove(int $userid, int $id): bool {
        global $DB;
        if (!$DB->record_exists(self::TABLE, ['id' => $id, 'userid' => $userid])) {
            return false;
        }
        $DB->delete_records(self::TABLE, ['id' => $id, 'userid' => $userid]);
        return true;
    }

    /**
     * Remove a user's browser by its address (the browser turned push off).
     *
     * @param int $userid
     * @param string $endpoint
     * @return bool
     */
    public static function remove_endpoint(int $userid, string $endpoint): bool {
        global $DB;
        $conditions = ['endpointhash' => hash('sha256', $endpoint), 'userid' => $userid];
        if (!$DB->record_exists(self::TABLE, $conditions)) {
            return false;
        }
        $DB->delete_records(self::TABLE, $conditions);
        return true;
    }

    /**
     * Forget a browser the push service says is gone.
     *
     * @param stdClass $sub
     */
    public static function forget(stdClass $sub): void {
        global $DB;
        $DB->delete_records(self::TABLE, ['id' => $sub->id]);
    }

    /**
     * Note a push the service accepted; the clock for "never confirms" starts at the first unconfirmed one.
     *
     * @param stdClass $sub
     */
    public static function sent(stdClass $sub): void {
        global $DB;
        if (empty($sub->pendingsince)) {
            $sub->pendingsince = time();
            $DB->set_field(self::TABLE, 'pendingsince', $sub->pendingsince, ['id' => $sub->id]);
        }
    }

    /**
     * The browser showed a notification and said so.
     *
     * @param string $token the subscription's acktoken
     * @return bool whether the token belongs to a browser
     */
    public static function acknowledge(string $token): bool {
        global $DB;
        if (strlen($token) !== 32 || !($sub = $DB->get_record(self::TABLE, ['acktoken' => $token]))) {
            return false;
        }
        $DB->update_record(self::TABLE, (object)['id' => $sub->id, 'timeacked' => time(), 'pendingsince' => 0]);
        return true;
    }

    /**
     * Whether a browser has gone quiet: pushes accepted, none confirmed for the configured number of days.
     *
     * @param stdClass $sub
     * @param int|null $now
     * @return bool
     */
    public static function is_stale(stdClass $sub, ?int $now = null): bool {
        $days = max(1, (int)(get_config('message_webpush', 'staledays') ?: 3));
        return !empty($sub->pendingsince) && ($now ?? time()) - $sub->pendingsince > $days * DAYSECS;
    }
}
