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
use message_webpush\local\crypto;
use message_webpush\local\subscriptions;

#[\PHPUnit\Framework\Attributes\CoversClass(\message_webpush\external\subscribe::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\message_webpush\external\unsubscribe::class)]
/**
 * Tests for the web services the browsers page calls.
 *
 * @package    message_webpush
 * @copyright  2026 DevLMS
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \message_webpush\external\subscribe
 * @covers     \message_webpush\external\unsubscribe
 */
final class subscribe_test extends \advanced_testcase {
    /**
     * Arguments as the browser sends them.
     *
     * @param string $endpoint
     * @return array
     */
    private function args(string $endpoint = 'https://fcm.googleapis.com/fcm/send/abc'): array {
        return [
            'endpoint' => $endpoint,
            'p256dh' => crypto::b64u_encode(crypto::generate_keys()['public']),
            'auth' => crypto::b64u_encode(random_bytes(16)),
            'label' => 'Firefox on Linux',
        ];
    }

    public function test_a_user_turns_on_and_off_their_own_browser(): void {
        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user();
        $this->setUser($user);

        $args = $this->args();
        $result = external_api::clean_returnvalue(subscribe::execute_returns(), subscribe::execute(...array_values($args)));
        $this->assertTrue($result['saved']);
        $saved = subscriptions::for_user($user->id);
        $this->assertCount(1, $saved);
        $this->assertSame('Firefox on Linux', $saved[0]->label);

        $result = external_api::clean_returnvalue(unsubscribe::execute_returns(), unsubscribe::execute($args['endpoint']));
        $this->assertTrue($result['removed']);
        $this->assertSame([], subscriptions::for_user($user->id));
    }

    public function test_an_unknown_push_service_is_refused(): void {
        $this->resetAfterTest();
        $this->setUser($this->getDataGenerator()->create_user());
        $this->expectException(\invalid_parameter_exception::class);
        subscribe::execute(...array_values($this->args('https://169.254.169.254/latest/meta-data')));
    }

    public function test_guests_cannot_turn_it_on(): void {
        $this->resetAfterTest();
        $this->setGuestUser();
        $this->expectException(\moodle_exception::class);
        subscribe::execute(...array_values($this->args()));
    }

    public function test_the_capability_can_be_taken_away(): void {
        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user();
        $role = $this->getDataGenerator()->create_role();
        assign_capability('moodle/user:editownmessageprofile', CAP_PROHIBIT, $role, \context_system::instance()->id);
        role_assign($role, $user->id, \context_system::instance()->id);
        $this->setUser($user);
        $this->expectException(\required_capability_exception::class);
        subscribe::execute(...array_values($this->args()));
    }

    public function test_someone_else_cannot_remove_my_browser(): void {
        $this->resetAfterTest();
        $me = $this->getDataGenerator()->create_user();
        $this->setUser($me);
        $args = $this->args();
        subscribe::execute(...array_values($args));
        $this->setUser($this->getDataGenerator()->create_user());
        $this->assertFalse(unsubscribe::execute($args['endpoint'])['removed']);
        $this->assertCount(1, subscriptions::for_user($me->id));
    }
}
