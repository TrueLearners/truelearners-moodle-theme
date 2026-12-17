<?php
// SPDX-License-Identifier: GPL-3.0-or-later
define('NO_MOODLE_COOKIES', true);
define('NO_DEBUG_DISPLAY', true);
define('WS_SERVER', true);
// During plugin upgrades only authenticated admin installation status is dispatched.
define('NO_UPGRADE_CHECK', true);
require_once(__DIR__.'/../../config.php');
require_once($CFG->dirroot.'/webservice/lib.php');

use webservice_trueagent\local\mcp_server;

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

// Discovery remains public even when the transport is not enabled yet.
$auth = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';
if (parse_url($CFG->wwwroot,PHP_URL_SCHEME)==='https' && $auth === '' && in_array($_SERVER['REQUEST_METHOD'],['GET','HEAD','POST'],true)) {
    header('WWW-Authenticate: '.\webservice_trueagent\local\oauth::challenge());
    http_response_code(401);
    if ($_SERVER['REQUEST_METHOD']!=='HEAD') echo json_encode(['error'=>'Authentication required',
        'resource_metadata'=>\webservice_trueagent\local\oauth::issuer().'/metadata.php?resource=1']);
    exit;
}

$reply = static function (array $body, int $status = 200): never {
    http_response_code($status);
    echo json_encode($body, JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
};
if (empty($CFG->enablewebservices) || !get_config('webservice_trueagent', 'enabled') ||
        !in_array('trueagent', explode(',', $CFG->webserviceprotocols ?? ''), true)) {
    $reply(['error'=>'Endpoint disabled'], 404);
}
if (parse_url($CFG->wwwroot, PHP_URL_SCHEME) !== 'https') {
    $reply(['error'=>'HTTPS is required'], 403);
}
// Native server clients do not send an Origin. Browser clients must be same-origin.
$site = parse_url($CFG->wwwroot);
$origin = $site['scheme'].'://'.$site['host'].(isset($site['port']) ? ':'.$site['port'] : '');
if (!empty($_SERVER['HTTP_ORIGIN']) && $_SERVER['HTTP_ORIGIN'] !== $origin) {
    $reply(['error'=>'Origin not allowed'], 403);
}
$auth = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';
$server = new mcp_server(WEBSERVICE_AUTHMETHOD_PERMANENT_TOKEN);
$allowed = false;
if (preg_match('/^Bearer ([a-zA-Z0-9]{16,128})$/iD', $auth, $match)) {
    try {
        $allowed = \webservice_trueagent\local\oauth::access_allowed($match[1]) && $server->connect($match[1]);
    } catch (Throwable $exception) {
        $allowed = false;
    }
}
if (!$allowed) {
    header('WWW-Authenticate: Bearer resource_metadata="'.(new moodle_url('/webservice/trueagent/metadata.php',['resource'=>1]))->out(false).'"');
    $reply(['error'=>'A valid token for the dedicated Moodle MCP service is required'], 401);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    $reply(['error'=>'Use POST'],405);
}

$error = static function (int $code, string $message, mixed $id = null) use ($reply): never {
    $reply(['jsonrpc'=>'2.0', 'id'=>$id, 'error'=>['code'=>$code, 'message'=>$message]], 400);
};
$contenttype = strtolower(trim(explode(';', $_SERVER['CONTENT_TYPE'] ?? '')[0]));
if ($contenttype !== 'application/json') {
    $reply(['error'=>'Use application/json'], 415);
}
$version = $_SERVER['HTTP_MCP_PROTOCOL_VERSION'] ?? '';
if ($version !== '' && !mcp_server::supports($version)) {
    $reply(['error'=>'Unsupported MCP protocol version'], 400);
}
$raw = file_get_contents('php://input', false, null, 0, 1048577);
if ($raw === false || strlen($raw) > 1048576) {
    $reply(['error'=>'Request too large'], 413);
}
try {
    $request = json_decode($raw, false, 64, JSON_THROW_ON_ERROR);
} catch (JsonException $exception) {
    $error(-32700, 'Parse error');
}
if (!$request instanceof stdClass || ($request->jsonrpc ?? '') !== '2.0' || !is_string($request->method ?? null)) {
    $error(-32600, 'Invalid request');
}
if (!property_exists($request, 'id')) {
    http_response_code(202);
    exit;
}
if (!is_string($request->id) && !is_int($request->id)) {
    $error(-32600, 'Invalid request ID');
}
$params = $request->params ?? (object)[];
if (!$params instanceof stdClass) {
    $error(-32602, 'Invalid parameters', $request->id);
}
$reply(['jsonrpc'=>'2.0', 'id'=>$request->id] + $server->dispatch($request->method, $params));
