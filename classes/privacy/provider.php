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

namespace message_webpush\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\transform;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;
use message_webpush\local\subscriptions;

/**
 * Privacy provider: the browsers a user turned on, kept in the system context, and the push service they use.
 *
 * @package    message_webpush
 * @copyright  2026 DevLMS
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class provider implements
    \core_privacy\local\metadata\provider,
    \core_privacy\local\request\core_userlist_provider,
    \core_privacy\local\request\plugin\provider {
    #[\Override]
    public static function get_metadata(collection $collection): collection {
        $collection->add_database_table(subscriptions::TABLE, [
            'userid' => 'privacy:metadata:subs:userid',
            'endpoint' => 'privacy:metadata:subs:endpoint',
            'p256dh' => 'privacy:metadata:subs:keys',
            'auth' => 'privacy:metadata:subs:keys',
            'label' => 'privacy:metadata:subs:label',
            'timecreated' => 'privacy:metadata:subs:timecreated',
            'timeacked' => 'privacy:metadata:subs:timeacked',
        ], 'privacy:metadata:subs');
        $collection->add_external_location_link('pushservice', [
            'endpoint' => 'privacy:metadata:pushservice:endpoint',
            'message' => 'privacy:metadata:pushservice:message',
        ], 'privacy:metadata:pushservice');
        return $collection;
    }

    #[\Override]
    public static function get_contexts_for_userid(int $userid): contextlist {
        global $DB;
        $contextlist = new contextlist();
        if ($DB->record_exists(subscriptions::TABLE, ['userid' => $userid])) {
            $contextlist->add_system_context();
        }
        return $contextlist;
    }

    #[\Override]
    public static function get_users_in_context(userlist $userlist) {
        if ($userlist->get_context()->contextlevel != CONTEXT_SYSTEM) {
            return;
        }
        $userlist->add_from_sql('userid', 'SELECT userid FROM {' . subscriptions::TABLE . '}', []);
    }

    #[\Override]
    public static function export_user_data(approved_contextlist $contextlist) {
        global $DB;
        $context = \context_system::instance();
        if (!in_array($context->id, $contextlist->get_contextids())) {
            return;
        }
        $rows = $DB->get_records(subscriptions::TABLE, ['userid' => $contextlist->get_user()->id], 'timecreated, id');
        if (!$rows) {
            return;
        }
        // The address and keys are the browser's secrets: the export says which browsers, not how to reach them.
        $browsers = array_map(fn($row) => (object) [
            'label' => $row->label,
            'turnedon' => transform::datetime($row->timecreated),
            'lastconfirmed' => $row->timeacked ? transform::datetime($row->timeacked) : '-',
        ], array_values($rows));
        writer::with_context($context)->export_data(
            [get_string('pluginname', 'message_webpush')],
            (object) ['browsers' => $browsers]
        );
    }

    #[\Override]
    public static function delete_data_for_all_users_in_context(\context $context) {
        global $DB;
        if ($context->contextlevel == CONTEXT_SYSTEM) {
            $DB->delete_records(subscriptions::TABLE);
        }
    }

    #[\Override]
    public static function delete_data_for_user(approved_contextlist $contextlist) {
        global $DB;
        if (in_array(\context_system::instance()->id, $contextlist->get_contextids())) {
            $DB->delete_records(subscriptions::TABLE, ['userid' => $contextlist->get_user()->id]);
        }
    }

    #[\Override]
    public static function delete_data_for_users(approved_userlist $userlist) {
        global $DB;
        if ($userlist->get_context()->contextlevel != CONTEXT_SYSTEM || !$userlist->get_userids()) {
            return;
        }
        [$in, $params] = $DB->get_in_or_equal($userlist->get_userids());
        $DB->delete_records_select(subscriptions::TABLE, "userid $in", $params);
    }
}
