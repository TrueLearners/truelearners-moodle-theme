<?php
define('NO_MOODLE_COOKIES',true);
define('NO_DEBUG_DISPLAY',true);
require_once(__DIR__.'/../../config.php');
require_once($CFG->dirroot.'/webservice/lib.php');
header('Content-Type: application/json');
header('Cache-Control: no-store');
$fail=static function(){http_response_code(400);echo json_encode(['error'=>'invalid_grant']);exit;};
if ($_SERVER['REQUEST_METHOD']!=='POST' || !is_https() || !get_config('webservice_trueagent','enabled')) $fail();
$code=required_param('code',PARAM_ALPHANUM);
$verifier=required_param('code_verifier',PARAM_RAW_TRIMMED);
$name='code_'.hash('sha256',$code);
$lock=\core\lock\lock_config::get_lock_factory('webservice_trueagent')->get_lock($name,3);
if (!$lock) $fail();
try {
    $grant=json_decode((string)get_config('webservice_trueagent',$name));
    unset_config($name,'webservice_trueagent');
    $hash=rtrim(strtr(base64_encode(hash('sha256',$verifier,true)),'+/','-_'),'=');
    if (!$grant || $grant->expires<time() || !preg_match('/^[a-zA-Z0-9._~-]{43,128}$/D',$verifier) ||
            !hash_equals($grant->challenge,$hash) ||
            $grant->client!==required_param('client_id',PARAM_ALPHANUMEXT) ||
            $grant->redirect!==required_param('redirect_uri',PARAM_URL) ||
            $grant->resource!==required_param('resource',PARAM_URL) ||
            required_param('grant_type',PARAM_ALPHAEXT)!=='authorization_code') $fail();
    $user=$DB->get_record('user',['id'=>$grant->userid,'deleted'=>0,'suspended'=>0],'*',MUST_EXIST);
    if (!has_capability('webservice/trueagent:use',context_system::instance(),$user)) $fail();
    $service=$DB->get_record('external_services',['shortname'=>'truelearners_mcp','enabled'=>1],'*',MUST_EXIST);
    \core\session\manager::set_user($user);
    $token=\core_external\util::generate_token(EXTERNAL_TOKEN_PERMANENT,$service,$user->id,
        context_system::instance(),time()+3600,'','MCP OAuth '.$grant->client);
    echo json_encode(['access_token'=>$token,'token_type'=>'Bearer','expires_in'=>3600,'scope'=>'moodle']);
} finally {
    $lock->release();
}
