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

namespace message_webpush\external;

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_single_structure;
use core_external\external_value;
use message_webpush\local\subscriptions;

/**
 * Save the browser the user is in as one that gets their notifications.
 *
 * @package    message_webpush
 * @copyright  2026 DevLMS
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class subscribe extends external_api {
    /**
     * Parameters: the browser's PushSubscription.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'endpoint' => new external_value(PARAM_RAW_TRIMMED, 'PushSubscription.endpoint, checked against the push service list'),
            'p256dh' => new external_value(PARAM_ALPHANUMEXT, 'getKey("p256dh"), base64url'),
            'auth' => new external_value(PARAM_ALPHANUMEXT, 'getKey("auth"), base64url'),
            'label' => new external_value(PARAM_NOTAGS, 'Browser and system, for the list', VALUE_DEFAULT, ''),
        ]);
    }

    /**
     * Save it.
     *
     * @param string $endpoint
     * @param string $p256dh
     * @param string $auth
     * @param string $label
     * @return array
     */
    public static function execute(string $endpoint, string $p256dh, string $auth, string $label = ''): array {
        global $USER;
        $params = self::validate_parameters(
            self::execute_parameters(),
            ['endpoint' => $endpoint, 'p256dh' => $p256dh, 'auth' => $auth, 'label' => $label]
        );
        $context = \context_system::instance();
        self::validate_context($context);
        if (isguestuser()) {
            throw new \moodle_exception('noguest');
        }
        require_capability('moodle/user:editownmessageprofile', $context);
        subscriptions::add($USER->id, $params['endpoint'], $params['p256dh'], $params['auth'], $params['label']);
        return ['saved' => true];
    }

    /**
     * Returns.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'saved' => new external_value(PARAM_BOOL, 'The browser is saved'),
        ]);
    }
}
