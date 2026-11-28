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
 * Install steps.
 *
 * @package    message_webpush
 * @copyright  2026 DevLMS
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Add the processor record, off until an administrator turns it on, and try to create the site's push keys.
 *
 * @return bool
 */
function xmldb_message_webpush_install(): bool {
    global $DB;
    $DB->insert_record('message_processors', (object)['name' => 'webpush']);
    $class = \core_plugin_manager::resolve_plugininfo_class('message');
    $class::enable_plugin('webpush', 0);
    // Never fail the install over keys: the settings page says when PHP cannot make them.
    \message_webpush\local\keys::get();
    return true;
}
