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

/**
 * Test data generator.
 *
 * @package    message_webpush
 * @copyright  2026 DevLMS
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class message_webpush_generator extends component_generator_base {
    /** @var int Counter for distinct endpoints. */
    private int $count = 0;

    /**
     * A browser with notifications on, with real keys and a push service address.
     *
     * @param array $record userid required; label, timeacked, pendingsince optional
     * @return stdClass
     */
    public function create_subscription(array $record): stdClass {
        global $DB;
        $this->count++;
        $sub = \message_webpush\local\subscriptions::add(
            (int)$record['userid'],
            $record['endpoint'] ?? 'https://fcm.googleapis.com/fcm/send/generated-' . $this->count . '-' . random_string(8),
            \message_webpush\local\crypto::b64u_encode(\message_webpush\local\crypto::generate_keys()['public']),
            \message_webpush\local\crypto::b64u_encode(random_bytes(16)),
            $record['label'] ?? 'Chrome / Windows'
        );
        foreach (['timeacked', 'pendingsince'] as $field) {
            if (isset($record[$field])) {
                $DB->set_field('message_webpush_subs', $field, (int)$record[$field], ['id' => $sub->id]);
                $sub->$field = (int)$record[$field];
            }
        }
        return $sub;
    }
}
