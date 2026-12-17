<?php
// SPDX-License-Identifier: GPL-3.0-or-later
define('NO_MOODLE_COOKIES', true);
define('NO_DEBUG_DISPLAY', true);
require_once(__DIR__.'/../../config.php');
use webservice_trueagent\local\oauth;
header('Content-Type: application/json');
header('Cache-Control: no-store');
$fail = static function(int $status, string $error): never {
    http_response_code($status); echo json_encode(['error'=>$error]); exit;
};
if (!is_https() || !get_config('webservice_trueagent', 'enabled')) $fail(404, 'not_found');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Allow: POST'); $fail(405, 'invalid_request'); }
if (strtolower(trim(explode(';', $_SERVER['CONTENT_TYPE'] ?? '')[0])) !== 'application/json') $fail(415, 'invalid_client_metadata');
$raw = file_get_contents('php://input', false, null, 0, 16385);
$input = strlen($raw) <= 16384 ? json_decode($raw, true) : null;
if (!is_array($input) || array_is_list($input)) $fail(400, 'invalid_client_metadata');
$lock = \core\lock\lock_config::get_lock_factory('webservice_trueagent')->get_lock('registration', 3);
if (!$lock) $fail(429, 'temporarily_unavailable');
try {
    // Bound public registration storage and rate without storing requester IP addresses.
    $count = 0;
    foreach ((array)get_config('webservice_trueagent') as $key=>$value) if (str_starts_with($key, 'client_')) $count++;
    $rate = json_decode((string)get_config('webservice_trueagent', 'registration_rate'));
    if (!$rate || $rate->start < time()-60) $rate = (object)['start'=>time(), 'count'=>0];
    if ($count >= 2000 || $rate->count >= 20) $fail(429, 'temporarily_unavailable');
    $record = oauth::register($input);
    $rate->count++;
    set_config('registration_rate', json_encode($rate), 'webservice_trueagent');
    http_response_code(201);
    echo json_encode(['client_id'=>$record->client_id, 'client_id_issued_at'=>$record->created,
        'client_name'=>$record->client_name, 'redirect_uris'=>$record->redirect_uris,
        'token_endpoint_auth_method'=>'none', 'grant_types'=>['authorization_code','refresh_token'], 'response_types'=>['code']]);
} catch (\invalid_parameter_exception $error) {
    $fail(400, 'invalid_client_metadata');
} finally { $lock->release(); }
