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

namespace message_webpush\local;

#[\PHPUnit\Framework\Attributes\CoversClass(\message_webpush\local\subscriptions::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\message_webpush\local\hosts::class)]
/**
 * Tests for storing browser subscriptions.
 *
 * @package    message_webpush
 * @copyright  2026 DevLMS
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \message_webpush\local\subscriptions
 * @covers     \message_webpush\local\hosts
 */
final class subscriptions_test extends \advanced_testcase {
    /**
     * Valid keys for a subscription.
     *
     * @return array [p256dh, auth] as base64url
     */
    private function keys(): array {
        return [crypto::b64u_encode(crypto::generate_keys()['public']), crypto::b64u_encode(random_bytes(16))];
    }

    /**
     * Push services browsers really use, from the Pushpad list and Apple's documentation.
     *
     * @return array
     */
    public static function known_endpoints(): array {
        return [
            'chrome' => ['https://fcm.googleapis.com/fcm/send/f1LsxkKphfQ:APA91bF'],
            'old chrome' => ['https://android.googleapis.com/gcm/send/f1LsxkKphfQ'],
            'firefox' => ['https://updates.push.services.mozilla.com/wpush/v2/gAAAAABk'],
            'edge' => ['https://wns2-par02p.notify.windows.com/w/?token=BQYAAA'],
            'safari' => ['https://web.push.apple.com/QGuQyavXutnMH'],
        ];
    }

    /**
     * Addresses that must never be accepted.
     *
     * @return array
     */
    public static function refused_endpoints(): array {
        return [
            'plain http' => ['http://fcm.googleapis.com/fcm/send/x'],
            'internal host' => ['https://10.0.0.5/fcm/send/x'],
            'look-alike host' => ['https://fcm.googleapis.com.evil.example/x'],
            'suffix trick' => ['https://evilpush.apple.com.example/x'],
            'bare wildcard domain' => ['https://push.apple.com/x'],
            'user info' => ['https://user:pass@fcm.googleapis.com/x'],
            'other port' => ['https://fcm.googleapis.com:8080/x'],
            'not a url' => ['fcm.googleapis.com'],
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('known_endpoints')]
    /**
     * Each known push service passes the check.
     *
     * @dataProvider known_endpoints
     * @param string $endpoint
     */
    public function test_known_push_services_are_accepted(string $endpoint): void {
        $this->resetAfterTest();
        $this->assertTrue(hosts::allowed($endpoint));
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('refused_endpoints')]
    /**
     * Each other address fails the check and is never stored.
     *
     * @dataProvider refused_endpoints
     * @param string $endpoint
     */
    public function test_other_addresses_are_refused(string $endpoint): void {
        $this->resetAfterTest();
        $this->assertFalse(hosts::allowed($endpoint));
        $user = $this->getDataGenerator()->create_user();
        [$p256dh, $auth] = $this->keys();
        $this->expectException(\invalid_parameter_exception::class);
        subscriptions::add($user->id, $endpoint, $p256dh, $auth, 'Chrome');
    }

    public function test_admin_can_allow_another_push_service(): void {
        $this->resetAfterTest();
        $this->assertFalse(hosts::allowed('https://push.school.example/x'));
        set_config('extrahosts', "push.school.example\n*.push.partner.example", 'message_webpush');
        $this->assertTrue(hosts::allowed('https://push.school.example/x'));
        $this->assertTrue(hosts::allowed('https://eu.push.partner.example/x'));
    }

    public function test_bad_keys_are_refused(): void {
        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user();
        [$p256dh, $auth] = $this->keys();
        foreach ([[substr($p256dh, 2), $auth], [$p256dh, crypto::b64u_encode(random_bytes(8))], ['not base64 !', $auth]] as $pair) {
            try {
                subscriptions::add($user->id, 'https://fcm.googleapis.com/fcm/send/x', $pair[0], $pair[1], 'Chrome');
                $this->fail('Accepted bad keys');
            } catch (\invalid_parameter_exception $e) {
                $this->assertSame([], subscriptions::for_user($user->id));
            }
        }
    }

    public function test_a_browser_belongs_to_the_last_person_who_turned_it_on(): void {
        // A shared lab computer: student B turns on push in the browser student A used.
        $this->resetAfterTest();
        $a = $this->getDataGenerator()->create_user();
        $b = $this->getDataGenerator()->create_user();
        [$p256dh, $auth] = $this->keys();
        $endpoint = 'https://fcm.googleapis.com/fcm/send/lab-pc-12';
        $first = subscriptions::add($a->id, $endpoint, $p256dh, $auth, 'Chrome');
        $second = subscriptions::add($b->id, $endpoint, $p256dh, $auth, 'Chrome');

        $this->assertSame([], subscriptions::for_user($a->id), 'A no longer gets B\'s browser');
        $this->assertCount(1, subscriptions::for_user($b->id));
        $this->assertSame($first->id, $second->id);
        $this->assertNotSame($first->acktoken, $second->acktoken);
    }

    public function test_at_most_ten_browsers_per_person(): void {
        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user();
        for ($i = 1; $i <= 12; $i++) {
            [$p256dh, $auth] = $this->keys();
            subscriptions::add($user->id, "https://fcm.googleapis.com/fcm/send/device-$i", $p256dh, $auth, "Device $i");
        }
        $left = array_map(fn($s) => $s->label, subscriptions::for_user($user->id));
        $this->assertCount(subscriptions::MAX_PER_USER, $left);
        $this->assertNotContains('Device 1', $left, 'The oldest go first');
        $this->assertContains('Device 12', $left);
    }

    public function test_people_remove_only_their_own_browsers(): void {
        $this->resetAfterTest();
        $a = $this->getDataGenerator()->create_user();
        $b = $this->getDataGenerator()->create_user();
        [$p256dh, $auth] = $this->keys();
        $sub = subscriptions::add($a->id, 'https://fcm.googleapis.com/fcm/send/x', $p256dh, $auth, 'Chrome');
        $this->assertFalse(subscriptions::remove($b->id, $sub->id));
        $this->assertCount(1, subscriptions::for_user($a->id));
        $this->assertTrue(subscriptions::remove($a->id, $sub->id));
        $this->assertSame([], subscriptions::for_user($a->id));
    }

    public function test_label_is_plain_and_short(): void {
        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user();
        [$p256dh, $auth] = $this->keys();
        $sub = subscriptions::add(
            $user->id,
            'https://fcm.googleapis.com/fcm/send/x',
            $p256dh,
            $auth,
            '<script>x</script>' . str_repeat('a', 300)
        );
        $this->assertStringNotContainsString('<', $sub->label);
        $this->assertLessThanOrEqual(100, \core_text::strlen($sub->label));
    }
}
