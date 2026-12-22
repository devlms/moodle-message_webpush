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

#[\PHPUnit\Framework\Attributes\CoversClass(\message_webpush\local\crypto::class)]
/**
 * Tests for the Web Push encryption (RFC 8291) and VAPID (RFC 8292) code.
 *
 * @package    message_webpush
 * @copyright  2026 DevLMS
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \message_webpush\local\crypto
 */
final class crypto_test extends \basic_testcase {
    /**
     * Strip the spaces RFC 8291 puts inside long values.
     *
     * @param string $value
     * @return string raw bytes
     */
    private static function rfc(string $value): string {
        return crypto::b64u_decode(preg_replace('/\s+/', '', $value));
    }

    public function test_encrypts_the_rfc_8291_example_byte_for_byte(): void {
        // Every value from RFC 8291 section 5 and appendix A.
        $plaintext = self::rfc('V2hlbiBJIGdyb3cgdXAsIEkgd2FudCB0byBiZSBhIHdhdGVybWVsb24');
        $aspublic = self::rfc('BP4z9KsN6nGRTbVYI_c7VJSPQTBtkgcy27mlmlMoZIIg Dll6e3vCYLocInmYWAmS6TlzAC8wEqKK6PBru3jl7A8');
        $asprivate = self::rfc('yfWPiYE-n46HLnH0KqZOF1fJJU3MYrct3AELtAQ-oRw');
        $uapublic = self::rfc('BCVxsr7N_eNgVRqvHtD0zTZsEc6-VV- JvLexhqUzORcx aOzi6-AYWXvTBHm4bjyPjs7Vd8pZGH6SRpkNtoIAiw4');
        $salt = self::rfc('DGv6ra1nlYgDCS1FRnbzlw');
        $auth = self::rfc('BTBZMqHH6r4Tts7J_aSIgg');

        $body = crypto::encrypt($plaintext, $uapublic, $auth, [
            'public' => $aspublic,
            'private' => crypto::private_pem($asprivate, $aspublic),
        ], $salt);

        // The full request body printed in RFC 8291 section 5.
        $expected = 'DGv6ra1nlYgDCS1FRnbzlwAAEABBBP4z9KsN6nGRTbVYI_c7VJSPQTBtkgcy27ml' .
            'mlMoZIIgDll6e3vCYLocInmYWAmS6TlzAC8wEqKK6PBru3jl7A_yl95bQpu6cVPT' .
            'pK4Mqgkf1CXztLVBSt2Ks3oZwbuwXPXLWyouBWLVWGNWQexSgSxsj_Qulcy4a-fN';
        // The RFC prints Content-Length: 145, but the body it prints decodes to 144 bytes (86 + 41 + 1 + 16).
        $this->assertSame(144, strlen($body));
        $this->assertSame($expected, crypto::b64u_encode($body));
    }

    public function test_fresh_keys_and_salt_each_time(): void {
        $keys = crypto::generate_keys();
        $this->assertNotNull($keys, 'PHP OpenSSL can make P-256 keys here');
        $ua = crypto::generate_keys();
        $one = crypto::encrypt('hello', $ua['public'], random_bytes(16), $keys);
        $two = crypto::encrypt('hello', $ua['public'], random_bytes(16), $keys);
        $this->assertNotSame(substr($one, 0, 16), substr($two, 0, 16), 'A new salt for each message');
        // Header (86) + plaintext (5) + delimiter (1) + tag (16).
        $this->assertSame(108, strlen($one));
    }

    public function test_keys_are_raw_p256_points(): void {
        $keys = crypto::generate_keys();
        $this->assertSame(65, strlen($keys['public']));
        $this->assertSame("\x04", $keys['public'][0]);
        $this->assertStringContainsString('PRIVATE KEY', $keys['private']);
    }

    public function test_vapid_header_follows_rfc_8292(): void {
        $keys = crypto::generate_keys();
        $now = 1764320000;
        $header = crypto::vapid(
            'https://fcm.googleapis.com/fcm/send/abc:def',
            $keys['public'],
            $keys['private'],
            'https://school.example',
            $now
        );

        $b64u = '[-_A-Za-z0-9]+';
        $this->assertMatchesRegularExpression("/^vapid t=$b64u\\.$b64u\\.$b64u, k=$b64u\$/", $header);
        preg_match('/t=([^,]+), k=(.+)$/', $header, $m);
        [$head, $claims, $signature] = explode('.', $m[1]);
        $this->assertSame(['typ' => 'JWT', 'alg' => 'ES256'], json_decode(crypto::b64u_decode($head), true));
        $this->assertSame([
            'aud' => 'https://fcm.googleapis.com',
            'exp' => $now + 12 * HOURSECS,
            'sub' => 'https://school.example',
        ], json_decode(crypto::b64u_decode($claims), true));
        $this->assertSame($keys['public'], crypto::b64u_decode($m[2]));

        $raw = crypto::b64u_decode($signature);
        $this->assertSame(64, strlen($raw), 'ES256 in a JWT is r||s, 32 bytes each');
        $this->assertSame(1, openssl_verify(
            "$head.$claims",
            crypto::raw_to_der($raw),
            crypto::public_pem($keys['public']),
            OPENSSL_ALGO_SHA256
        ));
    }

    public function test_signatures_survive_short_r_and_s(): void {
        // DER drops leading zero bytes and adds one when the top bit is set; sign enough times to hit both cases.
        $keys = crypto::generate_keys();
        $pem = crypto::public_pem($keys['public']);
        for ($i = 0; $i < 300; $i++) {
            $data = "message $i";
            openssl_sign($data, $der, $keys['private'], OPENSSL_ALGO_SHA256);
            $raw = crypto::der_to_raw($der);
            $this->assertSame(64, strlen($raw));
            $this->assertSame(1, openssl_verify($data, crypto::raw_to_der($raw), $pem, OPENSSL_ALGO_SHA256));
        }
    }

    public function test_audience_keeps_a_port(): void {
        $keys = crypto::generate_keys();
        $header = crypto::vapid('https://push.example:8443/x', $keys['public'], $keys['private'], 'mailto:a@b.example', 0);
        preg_match('/t=[^.]+\.([^.]+)\./', $header, $m);
        $this->assertSame('https://push.example:8443', json_decode(crypto::b64u_decode($m[1]), true)['aud']);
    }
}
