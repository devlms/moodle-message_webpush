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

namespace message_webpush;

use GuzzleHttp\Psr7\Response;
use message_webpush\local\crypto;
use message_webpush\local\subscriptions;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/message/output/webpush/message_output_webpush.php');

#[\PHPUnit\Framework\Attributes\CoversClass(\message_output_webpush::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\message_webpush\local\sender::class)]
/**
 * Tests for the browser push message output.
 *
 * @package    message_webpush
 * @copyright  2026 DevLMS
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \message_output_webpush
 * @covers     \message_webpush\local\sender
 */
final class message_output_webpush_test extends \advanced_testcase {
    /** @var array browser key pairs by endpoint, so tests can decrypt what was sent */
    private array $browsers = [];

    /**
     * A notification like the ones core hands to outputs.
     *
     * @param \stdClass $user
     * @return \stdClass
     */
    private function message(\stdClass $user): \stdClass {
        return (object)[
            'userto' => $user,
            'userfrom' => \core_user::get_noreply_user(),
            'component' => 'mod_assign',
            'name' => 'assign_notification',
            'subject' => 'Essay 2 has been graded',
            'fullmessage' => 'Your essay got 14/20. Feedback is in the assignment.',
            'fullmessageformat' => FORMAT_PLAIN,
            'fullmessagehtml' => '<p>Your essay got 14/20.</p>',
            'smallmessage' => 'Essay 2 graded',
            'contexturl' => 'https://school.example/mod/assign/view.php?id=7',
            'notification' => 1,
        ];
    }

    /**
     * Turn on push in one (simulated) browser for a user.
     *
     * @param \stdClass $user
     * @param string $endpoint
     * @return \stdClass the subscription row
     */
    private function browser(
        \stdClass $user,
        string $endpoint = 'https://fcm.googleapis.com/fcm/send/dQw4w9WgXcQ:APA91b'
    ): \stdClass {
        $keys = crypto::generate_keys();
        $auth = random_bytes(16);
        $this->browsers[$endpoint] = $keys + ['auth' => $auth];
        return subscriptions::add(
            $user->id,
            $endpoint,
            crypto::b64u_encode($keys['public']),
            crypto::b64u_encode($auth),
            'Chrome on Windows'
        );
    }

    /**
     * Decrypt a request body the way the browser would.
     *
     * @param string $endpoint
     * @param string $body
     * @return array the JSON payload
     */
    private function open(string $endpoint, string $body): array {
        $browser = $this->browsers[$endpoint];
        $salt = substr($body, 0, 16);
        $keylength = ord($body[20]);
        $aspublic = substr($body, 21, $keylength);
        $record = substr($body, 21 + $keylength);
        $secret = openssl_pkey_derive(crypto::public_pem($aspublic), $browser['private'], 32);
        $ikm = hash_hkdf('sha256', $secret, 32, "WebPush: info\x00" . $browser['public'] . $aspublic, $browser['auth']);
        $cek = hash_hkdf('sha256', $ikm, 16, "Content-Encoding: aes128gcm\x00", $salt);
        $nonce = hash_hkdf('sha256', $ikm, 12, "Content-Encoding: nonce\x00", $salt);
        $plain = openssl_decrypt(substr($record, 0, -16), 'aes-128-gcm', $cek, OPENSSL_RAW_DATA, $nonce, substr($record, -16));
        $this->assertNotFalse($plain, 'The browser can decrypt the message');
        $this->assertSame("\x02", substr($plain, -1), 'Single record ends with the 0x02 delimiter');
        return json_decode(substr($plain, 0, -1), true);
    }

    public function test_sends_an_encrypted_push_the_browser_can_read(): void {
        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user();
        $sub = $this->browser($user);
        $history = [];
        ['mock' => $mock] = $this->get_mocked_http_client($history);
        $mock->append(new Response(201));

        $this->assertTrue((new \message_output_webpush())->send_message($this->message($user)));

        $request = $history[0]['request'];
        $this->assertSame('POST', $request->getMethod());
        $this->assertSame($sub->endpoint, (string)$request->getUri());
        $this->assertSame('aes128gcm', $request->getHeaderLine('Content-Encoding'));
        $this->assertSame('86400', $request->getHeaderLine('TTL'));
        $this->assertSame('normal', $request->getHeaderLine('Urgency'));
        $this->assertStringStartsWith('vapid t=', $request->getHeaderLine('Authorization'));
        $this->assertFalse($history[0]['options']['allow_redirects'], 'A push service never redirects');

        $payload = $this->open($sub->endpoint, (string)$request->getBody());
        $this->assertSame('Essay 2 has been graded', $payload['title']);
        $this->assertSame('Your essay got 14/20. Feedback is in the assignment.', $payload['body']);
        $this->assertSame('https://school.example/mod/assign/view.php?id=7', $payload['url']);
        $this->assertSame('ltr', $payload['dir']);
        $this->assertStringContainsString('/message/output/webpush/ack.php?t=' . $sub->acktoken, $payload['ack']);
    }

    public function test_user_without_a_browser_is_skipped(): void {
        $this->resetAfterTest();
        $history = [];
        $this->get_mocked_http_client($history);
        $user = $this->getDataGenerator()->create_user();
        $output = new \message_output_webpush();
        $this->assertFalse($output->is_user_configured($user));
        $this->assertFalse($output->send_message($this->message($user)));
        $this->assertCount(0, $history);
    }

    public function test_suspended_user_is_skipped(): void {
        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user();
        $this->browser($user);
        $user->suspended = 1;
        $this->assertFalse((new \message_output_webpush())->is_user_configured($user));
    }

    public function test_gone_browser_is_forgotten(): void {
        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user();
        $this->browser($user);
        ['mock' => $mock] = $this->get_mocked_http_client();
        $mock->append(new Response(410));

        $this->assertFalse((new \message_output_webpush())->send_message($this->message($user)));
        $this->assertSame([], subscriptions::for_user($user->id));
    }

    public function test_busy_push_service_keeps_the_browser_and_never_shows_the_address(): void {
        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user();
        $this->browser($user);
        ['mock' => $mock] = $this->get_mocked_http_client();
        $mock->append(new Response(429, ['Retry-After' => '30']));

        $this->assertFalse((new \message_output_webpush())->send_message($this->message($user)));
        $this->assertCount(1, subscriptions::for_user($user->id));
        $this->assertDebuggingCalled();
        foreach ($this->getDebuggingMessages() as $debug) {
            $this->assertStringNotContainsString('dQw4w9WgXcQ', $debug->message, 'The endpoint is a secret');
        }
        $this->resetDebugging();
    }

    public function test_network_error_is_a_failure_without_the_address(): void {
        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user();
        $this->browser($user);
        ['mock' => $mock] = $this->get_mocked_http_client();
        $mock->append(new \GuzzleHttp\Exception\ConnectException(
            'cURL error 28 for https://fcm.googleapis.com/fcm/send/dQw4w9WgXcQ:APA91b',
            new \GuzzleHttp\Psr7\Request('POST', 'https://fcm.googleapis.com/fcm/send/dQw4w9WgXcQ:APA91b')
        ));

        $this->assertFalse((new \message_output_webpush())->send_message($this->message($user)));
        foreach ($this->getDebuggingMessages() as $debug) {
            $this->assertStringNotContainsString('dQw4w9WgXcQ', $debug->message);
        }
        $this->resetDebugging();
    }

    public function test_one_working_browser_is_enough(): void {
        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user();
        $this->browser($user, 'https://updates.push.services.mozilla.com/wpush/v2/gAAAAAB');
        $this->browser($user, 'https://web.push.apple.com/QGuQyavXutnMH');
        ['mock' => $mock] = $this->get_mocked_http_client();
        $mock->append(new Response(410), new Response(201));

        $this->assertTrue((new \message_output_webpush())->send_message($this->message($user)));
        $this->assertCount(1, subscriptions::for_user($user->id));
    }

    public function test_browser_that_never_confirms_stops_counting(): void {
        $this->resetAfterTest();
        set_config('staledays', 3, 'message_webpush');
        $user = $this->getDataGenerator()->create_user();
        $sub = $this->browser($user);
        $output = new \message_output_webpush();
        ['mock' => $mock] = $this->get_mocked_http_client();
        $mock->append(new Response(201), new Response(201));

        // Accepted by the push service, but the browser has not said it showed it yet: still counts.
        $this->assertTrue($output->send_message($this->message($user)));
        $this->assertTrue($output->is_user_configured($user));

        // Four days without a confirmation: the hub should use another channel.
        global $DB;
        $DB->set_field('message_webpush_subs', 'pendingsince', time() - 4 * DAYSECS, ['id' => $sub->id]);
        $this->assertFalse($output->is_user_configured($user));
        $this->assertFalse($output->send_message($this->message($user)), 'Sent, but not counted as delivered');

        // The browser shows a notification and confirms: it counts again.
        $this->assertTrue(subscriptions::acknowledge($sub->acktoken));
        $this->assertTrue($output->is_user_configured($user));
        $this->assertFalse(subscriptions::acknowledge('wrongtoken'));
    }

    public function test_arabic_text_fits_the_push_limit_and_reads_right_to_left(): void {
        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user();
        $sub = $this->browser($user);
        $history = [];
        ['mock' => $mock] = $this->get_mocked_http_client($history);
        $mock->append(new Response(201));
        $message = $this->message($user);
        $message->subject = 'تم تقييم المقال الثاني';
        $message->fullmessage = str_repeat('حصلت على ١٤ من ٢٠. الملاحظات في المهمة. ', 200);

        $this->assertTrue((new \message_output_webpush())->send_message($message));
        $body = (string)$history[0]['request']->getBody();
        // RFC 8291: at most 4096 bytes of body, so 3993 of plaintext.
        $this->assertLessThanOrEqual(4096, strlen($body));
        $payload = $this->open($sub->endpoint, $body);
        $this->assertSame('تم تقييم المقال الثاني', $payload['title']);
        $this->assertStringStartsWith('حصلت على ١٤ من ٢٠.', $payload['body']);
        $this->assertTrue(mb_check_encoding($payload['body'], 'UTF-8'), 'Never cut inside a character');
    }

    public function test_arabic_user_gets_rtl(): void {
        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user();
        $sub = $this->browser($user);
        $history = [];
        ['mock' => $mock] = $this->get_mocked_http_client($history);
        $mock->append(new Response(201));
        $output = new \message_output_webpush();
        $this->assertSame('rtl', $output->payload($this->message($user), $sub, 'ar')['dir']);
        $this->assertSame('ar', $output->payload($this->message($user), $sub, 'ar')['lang']);
    }

    public function test_empty_text_falls_back_to_html_then_small_message(): void {
        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user();
        $sub = $this->browser($user);
        $message = $this->message($user);
        $message->fullmessage = '';
        $output = new \message_output_webpush();
        $this->assertSame('Your essay got 14/20.', $output->payload($message, $sub, 'en')['body']);
        $message->fullmessagehtml = '';
        $this->assertSame('Essay 2 graded', $output->payload($message, $sub, 'en')['body']);
    }

    public function test_message_send_reaches_the_browser(): void {
        $this->resetAfterTest();
        $this->preventResetByRollback();
        \core\plugininfo\message::enable_plugin('webpush', 1);
        set_config('message_provider_mod_assign_assign_notification_enabled', 'webpush', 'message');
        $user = $this->getDataGenerator()->create_user();
        $sub = $this->browser($user);
        $history = [];
        ['mock' => $mock] = $this->get_mocked_http_client($history);
        $mock->append(new Response(201));

        $message = new \core\message\message();
        $message->component = 'mod_assign';
        $message->name = 'assign_notification';
        $message->userfrom = \core_user::get_noreply_user();
        $message->userto = $user;
        $message->subject = 'Essay 2 has been graded';
        $message->fullmessage = 'Your essay got 14/20.';
        $message->fullmessageformat = FORMAT_PLAIN;
        $message->fullmessagehtml = '';
        $message->smallmessage = 'Essay 2 graded';
        $message->notification = 1;
        message_send($message);

        $this->assertCount(1, $history);
        $payload = $this->open($sub->endpoint, (string)$history[0]['request']->getBody());
        $this->assertSame('Essay 2 has been graded', $payload['title']);
    }

    public function test_no_keys_means_not_ready(): void {
        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user();
        $this->browser($user);
        set_config('vapidpublic', '', 'message_webpush');
        set_config('vapidprivate', '', 'message_webpush');
        // Keys are made again on demand; a site whose PHP cannot make them reports it instead of failing.
        $this->assertTrue((new \message_output_webpush())->is_system_configured());
        $this->assertNotSame('', get_config('message_webpush', 'vapidpublic'));
    }
}
