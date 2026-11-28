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

/**
 * Web Push message encryption (RFC 8291, aes128gcm from RFC 8188) and VAPID tokens (RFC 8292), with PHP OpenSSL only.
 *
 * @package    message_webpush
 * @copyright  2026 DevLMS
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class crypto {
    /** @var string DER prefix of a P-256 SubjectPublicKeyInfo; the 65-byte point follows. */
    private const SPKI_PREFIX = '3059301306072a8648ce3d020106082a8648ce3d030107034200';

    /** @var int Record size written in the header; one record holds the whole message (RFC 8291 section 4). */
    private const RECORD_SIZE = 4096;

    /**
     * Base64url without padding.
     *
     * @param string $bytes
     * @return string
     */
    public static function b64u_encode(string $bytes): string {
        return rtrim(strtr(base64_encode($bytes), '+/', '-_'), '=');
    }

    /**
     * Decode base64url, with or without padding.
     *
     * @param string $text
     * @return string bytes, '' when the text is not base64url
     */
    public static function b64u_decode(string $text): string {
        $decoded = base64_decode(strtr($text, '-_', '+/'), true);
        return $decoded === false ? '' : $decoded;
    }

    /**
     * A new P-256 key pair.
     *
     * @return array|null ['public' => 65 raw bytes, 'private' => PEM], or null when OpenSSL cannot make one
     */
    public static function generate_keys(): ?array {
        $key = @openssl_pkey_new(['curve_name' => 'prime256v1', 'private_key_type' => OPENSSL_KEYTYPE_EC]);
        if ($key === false || !@openssl_pkey_export($key, $pem)) {
            return null;
        }
        $details = openssl_pkey_get_details($key);
        if (empty($details['ec']['x']) || empty($details['ec']['y'])) {
            return null;
        }
        return ['public' => "\x04" . self::pad32($details['ec']['x']) . self::pad32($details['ec']['y']), 'private' => $pem];
    }

    /**
     * PEM for a raw uncompressed P-256 public point.
     *
     * @param string $raw 65 bytes starting with 0x04
     * @return string
     */
    public static function public_pem(string $raw): string {
        return "-----BEGIN PUBLIC KEY-----\n" . chunk_split(base64_encode(hex2bin(self::SPKI_PREFIX) . $raw), 64, "\n") .
            "-----END PUBLIC KEY-----\n";
    }

    /**
     * PEM (SEC 1) for a raw P-256 private scalar and its public point.
     *
     * @param string $d 32 bytes
     * @param string $public 65 bytes
     * @return string
     */
    public static function private_pem(string $d, string $public): string {
        $der = hex2bin('30770201010420') . $d . hex2bin('a00a06082a8648ce3d030107a144034200') . $public;
        return "-----BEGIN EC PRIVATE KEY-----\n" . chunk_split(base64_encode($der), 64, "\n") . "-----END EC PRIVATE KEY-----\n";
    }

    /**
     * Encrypt one push message for one browser subscription.
     *
     * @param string $plaintext at most 3993 bytes (RFC 8291 section 4)
     * @param string $uapublic the subscription's p256dh key, 65 raw bytes
     * @param string $auth the subscription's auth secret, 16 raw bytes
     * @param array|null $as sender key pair for this message; a new one is made when null (tests pass fixed ones)
     * @param string|null $salt 16 bytes; random when null
     * @return string the request body: aes128gcm header followed by the single record
     */
    public static function encrypt(
        string $plaintext,
        string $uapublic,
        string $auth,
        ?array $as = null,
        ?string $salt = null
    ): string {
        $as = $as ?? self::generate_keys();
        if ($as === null) {
            throw new \coding_exception('PHP OpenSSL cannot make P-256 keys');
        }
        $salt = $salt ?? random_bytes(16);

        $secret = openssl_pkey_derive(self::public_pem($uapublic), $as['private'], 32);
        if ($secret === false) {
            throw new \coding_exception('The browser key is not a P-256 point');
        }
        // RFC 8291 section 3.4: combine the ECDH secret with the auth secret, then RFC 8188 key and nonce.
        $ikm = hash_hkdf('sha256', $secret, 32, "WebPush: info\x00" . $uapublic . $as['public'], $auth);
        $cek = hash_hkdf('sha256', $ikm, 16, "Content-Encoding: aes128gcm\x00", $salt);
        $nonce = hash_hkdf('sha256', $ikm, 12, "Content-Encoding: nonce\x00", $salt);

        // Padding delimiter 0x02 marks the last (only) record.
        $cipher = openssl_encrypt($plaintext . "\x02", 'aes-128-gcm', $cek, OPENSSL_RAW_DATA, $nonce, $tag, '', 16);
        return $salt . pack('N', self::RECORD_SIZE) . chr(strlen($as['public'])) . $as['public'] . $cipher . $tag;
    }

    /**
     * The Authorization header value for one push service (RFC 8292 section 3).
     *
     * @param string $endpoint the subscription endpoint
     * @param string $public site public key, 65 raw bytes
     * @param string $private site private key, PEM
     * @param string $subject https URL or mailto: contact for the push service
     * @param int $now current time
     * @return string "vapid t=..., k=..."
     */
    public static function vapid(string $endpoint, string $public, string $private, string $subject, int $now): string {
        $parts = parse_url($endpoint);
        $audience = $parts['scheme'] . '://' . $parts['host'] . (isset($parts['port']) ? ':' . $parts['port'] : '');
        $head = self::b64u_encode(json_encode(['typ' => 'JWT', 'alg' => 'ES256']));
        // Expiry under the 24 hour maximum of RFC 8292 section 2.
        $claims = self::b64u_encode(json_encode(
            ['aud' => $audience, 'exp' => $now + 12 * HOURSECS, 'sub' => $subject],
            JSON_UNESCAPED_SLASHES
        ));
        if (!openssl_sign("$head.$claims", $der, $private, OPENSSL_ALGO_SHA256)) {
            throw new \coding_exception('Could not sign the VAPID token');
        }
        return 'vapid t=' . $head . '.' . $claims . '.' . self::b64u_encode(self::der_to_raw($der)) . ', k=' .
            self::b64u_encode($public);
    }

    /**
     * Turn an OpenSSL DER ECDSA signature into the 64-byte r||s form JWS uses (RFC 7518 section 3.4).
     *
     * @param string $der
     * @return string
     */
    public static function der_to_raw(string $der): string {
        // SEQUENCE { INTEGER r, INTEGER s }; P-256 signatures are short enough for one-byte lengths.
        $offset = 2;
        $out = '';
        for ($i = 0; $i < 2; $i++) {
            $length = ord($der[$offset + 1]);
            $out .= self::pad32(substr($der, $offset + 2, $length));
            $offset += 2 + $length;
        }
        return $out;
    }

    /**
     * Turn a 64-byte r||s signature back into DER, for openssl_verify.
     *
     * @param string $raw
     * @return string
     */
    public static function raw_to_der(string $raw): string {
        $body = '';
        foreach ([substr($raw, 0, 32), substr($raw, 32, 32)] as $int) {
            $int = ltrim($int, "\x00");
            if ($int === '' || ord($int[0]) > 0x7f) {
                $int = "\x00" . $int;
            }
            $body .= "\x02" . chr(strlen($int)) . $int;
        }
        return "\x30" . chr(strlen($body)) . $body;
    }

    /**
     * Left-pad or trim a big-endian integer to 32 bytes.
     *
     * @param string $int
     * @return string
     */
    private static function pad32(string $int): string {
        return str_pad(substr(ltrim($int, "\x00"), -32), 32, "\x00", STR_PAD_LEFT);
    }
}
