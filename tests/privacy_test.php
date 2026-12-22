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

use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;
use message_webpush\local\crypto;
use message_webpush\local\subscriptions;
use message_webpush\privacy\provider;

#[\PHPUnit\Framework\Attributes\CoversClass(\message_webpush\privacy\provider::class)]
/**
 * Privacy provider tests.
 *
 * @package    message_webpush
 * @copyright  2026 DevLMS
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \message_webpush\privacy\provider
 */
final class privacy_test extends \core_privacy\tests\provider_testcase {
    /**
     * Turn on one browser for a user.
     *
     * @param \stdClass $user
     * @param string $name
     */
    private function browser(\stdClass $user, string $name): void {
        subscriptions::add(
            $user->id,
            "https://fcm.googleapis.com/fcm/send/$name",
            crypto::b64u_encode(crypto::generate_keys()['public']),
            crypto::b64u_encode(random_bytes(16)),
            "Chrome $name"
        );
    }

    public function test_metadata_names_the_table_and_the_push_service(): void {
        $items = provider::get_metadata(new \core_privacy\local\metadata\collection('message_webpush'))->get_collection();
        $names = array_map(fn($item) => $item->get_name(), $items);
        $this->assertContains('message_webpush_subs', $names);
        $this->assertContains('pushservice', $names);
    }

    public function test_export_shows_browsers_but_not_their_secrets(): void {
        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user();
        $this->browser($user, 'a');
        $context = \context_system::instance();
        $this->assertSame([$context->id], array_map('intval', provider::get_contexts_for_userid($user->id)->get_contextids()));

        provider::export_user_data(new approved_contextlist($user, 'message_webpush', [$context->id]));
        $data = writer::with_context($context)->get_data([get_string('pluginname', 'message_webpush')]);
        $this->assertSame('Chrome a', $data->browsers[0]->label);
        $this->assertObjectNotHasProperty('auth', $data->browsers[0]);
        $this->assertObjectNotHasProperty('acktoken', $data->browsers[0]);
    }

    public function test_delete_for_one_user_and_for_everyone(): void {
        $this->resetAfterTest();
        $a = $this->getDataGenerator()->create_user();
        $b = $this->getDataGenerator()->create_user();
        $this->browser($a, 'a');
        $this->browser($b, 'b');
        $context = \context_system::instance();

        $userlist = new userlist($context, 'message_webpush');
        provider::get_users_in_context($userlist);
        $this->assertEqualsCanonicalizing([$a->id, $b->id], $userlist->get_userids());

        provider::delete_data_for_user(new approved_contextlist($a, 'message_webpush', [$context->id]));
        $this->assertSame([], subscriptions::for_user($a->id));
        $this->assertCount(1, subscriptions::for_user($b->id));

        provider::delete_data_for_users(new approved_userlist($context, 'message_webpush', [$b->id]));
        $this->assertSame([], subscriptions::for_user($b->id));

        $this->browser($a, 'c');
        provider::delete_data_for_all_users_in_context($context);
        $this->assertSame([], subscriptions::for_user($a->id));
    }
}
