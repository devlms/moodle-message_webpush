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
 * Web services for the browsers page.
 *
 * @package    message_webpush
 * @copyright  2026 DevLMS
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$functions = [
    'message_webpush_subscribe' => [
        'classname' => \message_webpush\external\subscribe::class,
        'description' => 'Save the current browser as one that gets the user\'s notifications.',
        'type' => 'write',
        'ajax' => true,
        'loginrequired' => true,
    ],
    'message_webpush_unsubscribe' => [
        'classname' => \message_webpush\external\unsubscribe::class,
        'description' => 'Stop sending the user\'s notifications to the current browser.',
        'type' => 'write',
        'ajax' => true,
        'loginrequired' => true,
    ],
];
