<?php

namespace App\Services;

use App\User;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

class TotpService
{
    private const BASE32_ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    public function generateSecret(): string
    {
        return $this->encodeBase32(random_bytes(20));
    }

    public function provisioningUri(User $user, string $secret): string
    {
        $issuer = (string) config('app.name', 'School Management System');
        $account = $user->email ?: $user->username;
        $label = rawurlencode($issuer.':'.$account);

        return 'otpauth://totp/'.$label.'?'.http_build_query([
            'secret' => $secret,
            'issuer' => $issuer,
            'algorithm' => 'SHA1',
            'digits' => 6,
            'period' => 30,
        ], '', '&', PHP_QUERY_RFC3986);
    }

    public function verify(string $secret, string $code, ?int $timestamp = null): bool
    {
        return $this->matchingCounter($secret, $code, $timestamp) !== null;
    }

    public function verifyAndConsume(User $user, string $code): bool
    {
        if (!$user->two_factor_secret) {
            return false;
        }

        $secret = Crypt::decryptString($user->two_factor_secret);
        $lastUsedCounter = $user->two_factor_last_used_counter === null
            ? null
            : (int) $user->two_factor_last_used_counter;
        $counter = $this->matchingCounter($secret, $code, null, $lastUsedCounter);
        if ($counter === null) {
            return false;
        }

        $query = DB::table($user->getTable())->where($user->getKeyName(), $user->getKey());
        if ($lastUsedCounter === null) {
            $query->whereNull('two_factor_last_used_counter');
        } else {
            $query->where('two_factor_last_used_counter', '<', $counter);
        }

        $updated = $query->update([
            'two_factor_last_used_counter' => $counter,
            'updated_at' => now(),
        ]);
        if ($updated !== 1) {
            return false;
        }

        $user->two_factor_last_used_counter = $counter;

        return true;
    }

    public function codeAt(string $secret, int $counter): string
    {
        $key = $this->decodeBase32($secret);
        if ($key === '') {
            return '';
        }

        $message = pack('N2', ($counter >> 32) & 0xffffffff, $counter & 0xffffffff);
        $hash = hash_hmac('sha1', $message, $key, true);
        $offset = ord($hash[strlen($hash) - 1]) & 0x0f;
        $value = unpack('N', substr($hash, $offset, 4))[1] & 0x7fffffff;

        return str_pad((string) ($value % 1000000), 6, '0', STR_PAD_LEFT);
    }

    private function encodeBase32(string $value): string
    {
        $encoded = '';
        $buffer = 0;
        $bits = 0;

        for ($index = 0, $length = strlen($value); $index < $length; $index++) {
            $buffer = ($buffer << 8) | ord($value[$index]);
            $bits += 8;

            while ($bits >= 5) {
                $bits -= 5;
                $encoded .= self::BASE32_ALPHABET[($buffer >> $bits) & 31];
            }

            $buffer &= (1 << $bits) - 1;
        }

        if ($bits > 0) {
            $encoded .= self::BASE32_ALPHABET[($buffer << (5 - $bits)) & 31];
        }

        return $encoded;
    }

    private function decodeBase32(string $value): string
    {
        $value = strtoupper(rtrim($value, '='));
        $decoded = '';
        $buffer = 0;
        $bits = 0;

        for ($index = 0, $length = strlen($value); $index < $length; $index++) {
            $digit = strpos(self::BASE32_ALPHABET, $value[$index]);
            if ($digit === false) {
                return '';
            }

            $buffer = ($buffer << 5) | $digit;
            $bits += 5;
            if ($bits >= 8) {
                $bits -= 8;
                $decoded .= chr(($buffer >> $bits) & 0xff);
                $buffer &= (1 << $bits) - 1;
            }
        }

        return $decoded;
    }

    private function matchingCounter(
        string $secret,
        string $code,
        ?int $timestamp = null,
        ?int $minimumCounter = null
    ): ?int {
        $code = preg_replace('/\s+/', '', trim($code));
        if (!preg_match('/^\d{6}$/', $code)) {
            return null;
        }

        $counter = intdiv($timestamp ?? time(), 30);
        for ($offset = -1; $offset <= 1; $offset++) {
            $candidate = $counter + $offset;
            if (
                $candidate >= 0
                && ($minimumCounter === null || $candidate > $minimumCounter)
                && hash_equals($this->codeAt($secret, $candidate), $code)
            ) {
                return $candidate;
            }
        }

        return null;
    }
}
