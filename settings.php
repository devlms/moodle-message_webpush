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
 * Settings.
 *
 * @package    message_webpush
 * @copyright  2026 DevLMS
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

if ($ADMIN->fulltree) {
    $ready = \message_webpush\local\keys::get() !== null;
    $status = $ready ? get_string('keysready', 'message_webpush') : get_string('nokeys', 'message_webpush');
    if (!is_https() && !in_array(parse_url($CFG->wwwroot, PHP_URL_HOST), ['localhost', '127.0.0.1'], true)) {
        $status .= ' ' . get_string('nothttps', 'message_webpush');
    }
    $settings->add(new admin_setting_heading(
        'message_webpush/status',
        get_string('status', 'message_webpush'),
        html_writer::tag('p', $status) . html_writer::tag('p', html_writer::link(
            new moodle_url('/message/output/webpush/devices.php'),
            get_string('trybrowsers', 'message_webpush')
        ))
    ));
    $settings->add(new admin_setting_configselect(
        'message_webpush/staledays',
        get_string('staledays', 'message_webpush'),
        get_string('staledays_desc', 'message_webpush'),
        3,
        [1 => 1, 2 => 2, 3 => 3, 5 => 5, 7 => 7, 14 => 14]
    ));
    $settings->add(new admin_setting_configtextarea(
        'message_webpush/extrahosts',
        get_string('extrahosts', 'message_webpush'),
        get_string('extrahosts_desc', 'message_webpush', implode(', ', \message_webpush\local\hosts::KNOWN)),
        '',
        PARAM_RAW_TRIMMED
    ));
}
