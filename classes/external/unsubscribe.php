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
 * Stop sending the user's notifications to the browser they are in.
 *
 * @package    message_webpush
 * @copyright  2026 DevLMS
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class unsubscribe extends external_api {
    /**
     * Parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'endpoint' => new external_value(PARAM_RAW_TRIMMED, 'PushSubscription.endpoint, checked against the push service list'),
        ]);
    }

    /**
     * Remove the user's own browser.
     *
     * @param string $endpoint
     * @return array
     */
    public static function execute(string $endpoint): array {
        global $USER;
        $params = self::validate_parameters(self::execute_parameters(), ['endpoint' => $endpoint]);
        self::validate_context(\context_system::instance());
        return ['removed' => subscriptions::remove_endpoint($USER->id, $params['endpoint'])];
    }

    /**
     * Returns.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'removed' => new external_value(PARAM_BOOL, 'A browser of this user was removed'),
        ]);
    }
}
