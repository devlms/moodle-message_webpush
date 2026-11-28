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
 * Browser push message processor.
 *
 * @package    message_webpush
 * @copyright  2026 DevLMS
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/message/output/lib.php');

/**
 * Sends Moodle notifications to the browsers a user turned on (Web Push, RFC 8030, 8291, 8292).
 *
 * @package    message_webpush
 * @copyright  2026 DevLMS
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class message_output_webpush extends message_output {
    #[\Override]
    public function send_message($message) {
        $user = is_object($message->userto) ? $message->userto : core_user::get_user($message->userto);
        if (empty($user) || !$this->is_user_configured($user) || !($keys = \message_webpush\local\keys::get())) {
            return false;
        }
        $lang = !empty($user->lang) ? $user->lang : ($GLOBALS['CFG']->lang ?? 'en');

        $delivered = false;
        foreach (\message_webpush\local\subscriptions::for_user($user->id) as $sub) {
            $stale = \message_webpush\local\subscriptions::is_stale($sub);
            $json = json_encode($this->payload($message, $sub, $lang), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            $status = \message_webpush\local\sender::send($sub, $json, $keys);
            if ($status >= 200 && $status < 300) {
                \message_webpush\local\subscriptions::sent($sub);
                // A browser that has stopped confirming still gets the push, but does not count as delivered.
                $delivered = $delivered || !$stale;
            } else if ($status === 404 || $status === 410) {
                // RFC 8030 section 7.3: the subscription has expired or was removed in the browser.
                \message_webpush\local\subscriptions::forget($sub);
            } else if ($status !== 0) {
                debugging('webpush: the push service answered ' . $status . ' for browser ' . $sub->id, DEBUG_DEVELOPER);
            }
        }
        return $delivered;
    }

    /**
     * What the service worker shows. Fits RFC 8291's 3993 bytes as JSON, cut only between characters.
     *
     * @param stdClass $message the message from core
     * @param stdClass $sub the browser it goes to
     * @param string $lang the recipient's language
     * @return array
     */
    public function payload(stdClass $message, stdClass $sub, string $lang): array {
        global $CFG;
        $text = trim((string)($message->fullmessage ?? ''));
        if ($text === '' && !empty($message->fullmessagehtml)) {
            $text = trim(html_to_text($message->fullmessagehtml, 0, false));
        }
        if ($text === '') {
            $text = trim((string)($message->smallmessage ?? ''));
        }
        $url = '';
        if (!empty($message->contexturl)) {
            $url = $message->contexturl instanceof moodle_url ? $message->contexturl->out(false) : (string)$message->contexturl;
        }

        $payload = [
            'title' => core_text::str_max_bytes((string)($message->subject ?? ''), 200),
            'body' => '',
            'url' => $url,
            'lang' => $lang,
            'dir' => self::direction($lang),
            'ack' => $CFG->wwwroot . '/message/output/webpush/ack.php?t=' . $sub->acktoken,
        ];
        $room = \message_webpush\local\sender::MAX_PLAINTEXT -
            strlen(json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        // The JSON encoder escapes quotes, backslashes and control characters: shrink until the encoded body fits.
        $body = core_text::str_max_bytes($text, max(0, $room));
        while ($body !== '' && strlen(json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) - 2 > $room) {
            $body = core_text::str_max_bytes($body, strlen($body) - 16);
        }
        $payload['body'] = $body;
        return $payload;
    }

    /** @var string[] Right-to-left languages, for sites without the language pack installed. */
    private const RTL = ['ar', 'ckb', 'dv', 'fa', 'he', 'ps', 'sd', 'ug', 'ur', 'yi'];

    /**
     * Text direction for a language: the language pack's own setting, else the base language code.
     *
     * @param string $lang
     * @return string 'rtl' or 'ltr'
     */
    public static function direction(string $lang): string {
        $strings = get_string_manager();
        if ($strings->translation_exists($lang, false)) {
            return $strings->get_string('thisdirection', 'langconfig', null, $lang) === 'rtl' ? 'rtl' : 'ltr';
        }
        return in_array(explode('_', $lang)[0], self::RTL, true) ? 'rtl' : 'ltr';
    }

    #[\Override]
    public function is_user_configured($user = null) {
        global $USER;
        $user = $user ?? $USER;
        if (
            empty($user->id) || !empty($user->deleted) || !empty($user->suspended) || ($user->auth ?? '') === 'nologin' ||
                isguestuser($user)
        ) {
            return false;
        }
        foreach (\message_webpush\local\subscriptions::for_user($user->id) as $sub) {
            if (!\message_webpush\local\subscriptions::is_stale($sub)) {
                return true;
            }
        }
        return false;
    }

    #[\Override]
    public function is_system_configured() {
        return \message_webpush\local\keys::get() !== null;
    }

    #[\Override]
    public function load_data(&$preferences, $userid) {
        $preferences->webpush_browsers = count(\message_webpush\local\subscriptions::for_user($userid));
    }

    #[\Override]
    public function config_form($preferences) {
        $count = (int)($preferences->webpush_browsers ?? 0);
        return html_writer::div(
            html_writer::tag('p', get_string('browsercount', 'message_webpush', $count)) .
            html_writer::link(
                new moodle_url('/message/output/webpush/devices.php'),
                get_string('managebrowsers', 'message_webpush'),
                ['class' => 'btn btn-secondary']
            )
        );
    }

    #[\Override]
    public function process_form($form, &$preferences) {
        // Browsers are turned on and off on the browsers page, which has to run in the browser itself.
    }

    #[\Override]
    public function get_default_messaging_settings() {
        return MESSAGE_PERMITTED;
    }
}
