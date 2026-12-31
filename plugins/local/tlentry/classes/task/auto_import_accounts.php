<?php
// This file is part of Moodle - http://moodle.org/
namespace local_tlentry\task;

defined('MOODLE_INTERNAL') || die();

/** Automatically provisions eligible Moodle accounts in Clerk without sending email. */
class auto_import_accounts extends \core\task\adhoc_task {
    public function execute(): void {
        global $DB, $CFG;
        $secret = trim((string)get_config('local_tlentry', 'clerksecretkey'));
        if ($secret === '') {
            mtrace('TrueLearners Clerk import: waiting for Clerk Backend API secret key; no accounts changed.');
            return;
        }
        if (get_config('local_tlentry', 'autoimportenabled') === '0') {
            mtrace('TrueLearners Clerk import: automatic import is disabled.');
            return;
        }
        $domain = strtolower(trim((string)get_config('local_tlentry', 'importdomain')));
        if ($domain === '') {
            $domain = 'truelearners.org';
        }
        $users = $DB->get_records_select('user', "deleted = 0 AND id <> :guestid AND email <> ''", ['guestid' => $CFG->siteguest], 'id ASC');
        $created = $existing = $skipped = $failed = 0;
        foreach ($users as $user) {
            $email = strtolower(trim((string)$user->email));
            if ($email === '' || str_ends_with($email, '@' . $domain)) {
                $skipped++;
                continue;
            }
            $externalid = 'moodle-user-' . (int)$user->id;
            $lookup = self::clerk_request($secret, 'GET', 'https://api.clerk.com/v1/users?external_id=' . rawurlencode($externalid));
            if ($lookup['status'] >= 200 && $lookup['status'] < 300 && !empty($lookup['data']['data'])) {
                $existing++;
                continue;
            }
            if ($lookup['status'] < 200 || $lookup['status'] >= 300) {
                $failed++;
                mtrace('TrueLearners Clerk import: lookup failed for Moodle user ID ' . (int)$user->id . ' (HTTP ' . $lookup['status'] . ').');
                continue;
            }
            $payload = [
                'external_id' => $externalid,
                'username' => 'tluser' . (int)$user->id,
                'email_address' => [$email],
                'email_address_identification_status' => ['reserved'],
                'first_name' => trim((string)$user->firstname) !== '' ? (string)$user->firstname : null,
                'last_name' => trim((string)$user->lastname) !== '' ? (string)$user->lastname : null,
                'public_metadata' => [
                    'moodleUserId' => (int)$user->id,
                    'moodleAuth' => (string)$user->auth,
                    'migrationSource' => 'truelearners-moodle',
                ],
                'skip_legal_checks' => true,
                'skip_password_requirement' => true,
                'banned' => !empty($user->suspended),
            ];
            $hash = (string)$user->password;
            if (preg_match('/^\$2[aby]\$[0-9]{2}\$[.\/A-Za-z0-9]{53}$/', $hash)) {
                $payload['password_digest'] = $hash;
                $payload['password_hasher'] = 'bcrypt';
                unset($payload['skip_password_requirement']);
            }
            $payload = array_filter($payload, static function($value) {
                return $value !== null;
            });
            $response = self::clerk_request($secret, 'POST', 'https://api.clerk.com/v1/users', $payload);
            if ($response['status'] >= 200 && $response['status'] < 300 && !empty($response['data']['id'])) {
                $created++;
                mtrace('TrueLearners Clerk import: created Clerk account for Moodle user ID ' . (int)$user->id . '.');
            } else {
                $failed++;
                $message = $response['data']['errors'][0]['long_message'] ?? $response['data']['errors'][0]['message'] ?? ('HTTP ' . $response['status']);
                mtrace('TrueLearners Clerk import: failed for Moodle user ID ' . (int)$user->id . ': ' . clean_param((string)$message, PARAM_TEXT));
            }
        }
        mtrace("TrueLearners Clerk import finished. Created: {$created}; already present: {$existing}; skipped: {$skipped}; failed: {$failed}.");
    }

    /** Make a Clerk Backend API request. */
    private static function clerk_request(string $secret, string $method, string $url, ?array $payload = null): array {
        $curl = new \curl();
        $curl->setHeader([
            'Authorization: Bearer ' . $secret,
            'Content-Type: application/json',
            'Accept: application/json',
        ]);
        if ($method === 'GET') {
            $body = $curl->get($url);
        } else {
            $json = json_encode($payload ?? [], JSON_UNESCAPED_SLASHES);
            $body = $curl->post($url, $json);
        }
        $info = $curl->get_info();
        $decoded = json_decode((string)$body, true);
        return ['status' => (int)($info['http_code'] ?? 0), 'data' => is_array($decoded) ? $decoded : []];
    }
}
