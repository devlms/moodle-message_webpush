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

use message_webpush\local\crypto;
use message_webpush\local\subscriptions;

#[\PHPUnit\Framework\Attributes\CoversClass(\message_webpush\local\subscriptions::class)]
/**
 * Tests for the confirmation the service worker sends back.
 *
 * @package    message_webpush
 * @copyright  2026 DevLMS
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \message_webpush\local\subscriptions::acknowledge
 */
final class ack_test extends \advanced_testcase {
    public function test_confirmation_clears_the_wait_and_records_the_time(): void {
        global $DB;
        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user();
        $sub = subscriptions::add(
            $user->id,
            'https://fcm.googleapis.com/fcm/send/x',
            crypto::b64u_encode(crypto::generate_keys()['public']),
            crypto::b64u_encode(random_bytes(16)),
            'Edge'
        );
        subscriptions::sent($sub);
        $this->assertGreaterThan(0, $DB->get_field(subscriptions::TABLE, 'pendingsince', ['id' => $sub->id]));

        $this->assertTrue(subscriptions::acknowledge($sub->acktoken));
        $row = $DB->get_record(subscriptions::TABLE, ['id' => $sub->id]);
        $this->assertEquals(0, $row->pendingsince);
        $this->assertGreaterThan(0, $row->timeacked);
    }

    public function test_tokens_of_the_wrong_shape_are_ignored(): void {
        $this->resetAfterTest();
        $this->assertFalse(subscriptions::acknowledge(''));
        $this->assertFalse(subscriptions::acknowledge(str_repeat('a', 31)));
        $this->assertFalse(subscriptions::acknowledge(str_repeat('a', 32)));
    }
}
