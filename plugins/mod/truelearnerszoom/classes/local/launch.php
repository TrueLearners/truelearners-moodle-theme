<?php
namespace mod_truelearnerszoom\local;
defined('MOODLE_INTERNAL') || die();

final class launch {
    public static function verify(string $token): object {
        global $CFG;
        $secret = (string)get_config('mod_truelearnerszoom', 'launchsecret');
        if (strlen($secret) < 32 || strlen($token) > 8192) {
            throw new \invalid_parameter_exception('Invalid launch configuration');
        }
        meeting::jwt();
        $claims = \Firebase\JWT\JWT::decode($token, new \Firebase\JWT\Key($secret, 'HS256'));
        if (!isset($claims->iss, $claims->aud, $claims->exp, $claims->iat, $claims->nonce, $claims->sub, $claims->activity) ||
                $claims->iss !== $CFG->wwwroot || $claims->aud !== meeting::appurl() ||
                !is_int($claims->exp) || !is_int($claims->iat) || $claims->exp <= $claims->iat ||
                $claims->exp - $claims->iat > 120 || $claims->iat > time() + 5 ||
                !is_string($claims->sub) || !ctype_digit($claims->sub) || (int)$claims->sub < 1 ||
                !is_int($claims->activity) || $claims->activity < 1 || !is_string($claims->nonce) ||
                !preg_match('/^[a-f0-9]{64}$/D', $claims->nonce)) {
            throw new \invalid_parameter_exception('Invalid launch claims');
        }
        return $claims;
    }
}
