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
 * The browsers in which the user gets notifications: turn this browser on or off, remove others.
 *
 * @package    message_webpush
 * @copyright  2026 DevLMS
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../../config.php');

use message_webpush\local\keys;
use message_webpush\local\subscriptions;

require_login(null, false);
if (isguestuser()) {
    throw new \moodle_exception('noguest');
}
$context = context_system::instance();
require_capability('moodle/user:editownmessageprofile', $context);

$url = new moodle_url('/message/output/webpush/devices.php');
$PAGE->set_url($url);
$PAGE->set_context($context);
$PAGE->set_pagelayout('standard');
$PAGE->set_title(get_string('browsers', 'message_webpush'));
$PAGE->set_heading(fullname($USER));
$PAGE->navbar->add(get_string('preferences'), new moodle_url('/user/preferences.php'));
$PAGE->navbar->add(get_string('notificationpreferences', 'message'), new moodle_url('/message/notificationpreferences.php'));
$PAGE->navbar->add(get_string('browsers', 'message_webpush'), $url);

$remove = optional_param('remove', 0, PARAM_INT);
if ($remove && confirm_sesskey()) {
    subscriptions::remove($USER->id, $remove);
    redirect($url, get_string('browserremoved', 'message_webpush'), null, \core\output\notification::NOTIFY_SUCCESS);
}

$enabled = \core_message\api::is_processor_enabled('webpush');
$public = keys::public_b64u();
$browsers = [];
foreach (subscriptions::for_user($USER->id) as $sub) {
    $browsers[] = [
        'id' => $sub->id,
        'label' => $sub->label !== '' ? $sub->label : get_string('unknownbrowser', 'message_webpush'),
        'added' => userdate($sub->timecreated, get_string('strftimedatetimeshort', 'langconfig')),
        'confirmed' => $sub->timeacked ? userdate($sub->timeacked, get_string('strftimedatetimeshort', 'langconfig')) : '',
        'stale' => subscriptions::is_stale($sub),
        'sesskey' => sesskey(),
        'action' => $url->out(false),
    ];
}

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('browsers', 'message_webpush'));
echo $OUTPUT->render_from_template('message_webpush/browsers', [
    'ready' => $enabled && $public !== '',
    'off' => !$enabled,
    'nokeys' => $enabled && $public === '',
    'browsers' => $browsers,
    'hasbrowsers' => !empty($browsers),
    'staledays' => max(1, (int)(get_config('message_webpush', 'staledays') ?: 3)),
    'preferencesurl' => (new moodle_url('/message/notificationpreferences.php'))->out(false),
]);
if ($enabled && $public !== '') {
    $PAGE->requires->js_call_amd('message_webpush/browsers', 'init', [
        $public,
        (new moodle_url('/message/output/webpush/sw.js'))->out(false),
        (new moodle_url('/message/output/webpush/'))->out(false),
        // Which browsers the server has for this user: the page shows "on" only for those, so a browser
        // someone else turned on (a shared computer) or one removed elsewhere reads "off".
        array_values(array_map(fn($sub) => $sub->endpointhash, subscriptions::for_user($USER->id))),
    ]);
}
echo $OUTPUT->footer();
