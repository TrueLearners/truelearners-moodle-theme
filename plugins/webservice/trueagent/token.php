<?php
// SPDX-License-Identifier: GPL-3.0-or-later
define('NO_MOODLE_COOKIES',true);
define('NO_DEBUG_DISPLAY',true);
require_once(__DIR__.'/../../config.php');
require_once($CFG->dirroot.'/webservice/lib.php');
use webservice_trueagent\local\oauth;
header('Content-Type: application/json');
header('Cache-Control: no-store');
header('Pragma: no-cache');
$fail=static function(string $error='invalid_grant'): never {http_response_code(400);echo json_encode(['error'=>$error]);exit;};
if ($_SERVER['REQUEST_METHOD']!=='POST' || !is_https() || !get_config('webservice_trueagent','enabled')) $fail();
$type=optional_param('grant_type','',PARAM_RAW_TRIMMED);
if (!in_array($type,['authorization_code','refresh_token'],true)) $fail('unsupported_grant_type');
$secret=optional_param($type==='refresh_token'?'refresh_token':'code','',PARAM_RAW_TRIMMED);
$refreshing=$type==='refresh_token';
if ($refreshing) {
    if (!preg_match('/^([a-f0-9]{48})\.([a-f0-9]{64})\.([a-f0-9]{64})$/D',$secret,$parts)) $fail();
    $familyid=$parts[1];
    $name='family_'.$familyid;
} else {
    if (!preg_match('/^[a-f0-9]{64}$/D',$secret)) $fail();
    $familyid=bin2hex(random_bytes(24));
    $name='code_'.hash('sha256',$secret);
}
$lock=\core\lock\lock_config::get_lock_factory('webservice_trueagent')->get_lock($type==='refresh_token'?'family_'.$familyid:$name,3);
if (!$lock) $fail();
try {
    $grant=oauth::stored($name);
    if (!$grant || $grant->expires<=time()) $fail();
    $client=required_param('client_id',PARAM_RAW_TRIMMED);
    $resource=optional_param('resource',$type==='refresh_token'?$grant->resource:'',PARAM_RAW_TRIMMED);
    if ($client!==$grant->client || $resource!==$grant->resource || $resource!==oauth::resource()) $fail();
    if (!in_array(optional_param('scope','moodle',PARAM_RAW_TRIMMED),['','moodle'],true)) $fail('invalid_scope');
    if ($type==='authorization_code') {
        unset_config($name,'webservice_trueagent');
        $verifier=required_param('code_verifier',PARAM_RAW_TRIMMED);
        $hash=rtrim(strtr(base64_encode(hash('sha256',$verifier,true)),'+/','-_'),'=');
        if (!preg_match('/^[a-zA-Z0-9._~-]{43,128}$/D',$verifier) || !hash_equals($grant->challenge,$hash) ||
                $grant->redirect!==required_param('redirect_uri',PARAM_RAW_TRIMMED)) $fail();
        $family=(object)['userid'=>$grant->userid,'client'=>$grant->client,'resource'=>$resource,
            'redirect'=>$grant->redirect,'created'=>time(),'clerklink'=>$grant->clerklink??0,'clerkversion'=>$grant->clerkversion??'', 'expires'=>time()+30*86400,'revoked'=>false,'signingkey'=>bin2hex(random_bytes(32))];
    } else {
        $family=$grant;
        if ($family->expires<=time() || !empty($family->revoked)) $fail();
        $signature=hash_hmac('sha256',$parts[1].'.'.$parts[2],$family->signingkey);
        if (!hash_equals($signature,$parts[3])) $fail();
        if (!hash_equals($family->refreshhash,hash('sha256',$secret))) {
            // A valid but previously rotated token revokes the whole connection.
            $family->revoked=true;
            set_config('family_'.$familyid,json_encode($family),'webservice_trueagent');
            $fail();
        }
    }
    if ((!empty($grant->clerklink) && !\webservice_trueagent\local\clerk_identity::grant_allowed($grant)) || !oauth::resolve($grant->client,$grant->redirect)) $fail();
    $user=$DB->get_record('user',['id'=>$grant->userid,'deleted'=>0,'suspended'=>0],'*',MUST_EXIST);
    if (empty($user->confirmed) || ($user->auth??'')==='nologin' ||
            !has_capability('webservice/trueagent:use',context_system::instance(),$user)) $fail();
    $service=$DB->get_record('external_services',['shortname'=>'truelearners_mcp','enabled'=>1,'restrictedusers'=>1],'*',MUST_EXIST);
    $member=$DB->get_record('external_services_users',['externalserviceid'=>$service->id,'userid'=>$user->id]);
    if (!$member || (!empty($member->validuntil) && $member->validuntil<=time()) ||
            (!empty($member->iprestriction) && !address_in_subnet(getremoteaddr(),$member->iprestriction)) ||
            (!empty($service->requiredcapability) && !has_capability($service->requiredcapability,context_system::instance(),$user))) $fail();
    \core\session\manager::set_user($user);
    $expires=min(time()+3600,$family->expires);
    $token=\core_external\util::generate_token(EXTERNAL_TOKEN_PERMANENT,$service,$user->id,
        context_system::instance(),$expires,'','MCP OAuth '.substr($grant->client,0,100));
    $payload=$familyid.'.'.bin2hex(random_bytes(32));
    $refresh=$payload.'.'.hash_hmac('sha256',$payload,$family->signingkey);
    $family->refreshhash=hash('sha256',$refresh);
    $transaction=$DB->start_delegated_transaction();
    set_config('family_'.$familyid,json_encode($family),'webservice_trueagent');
    set_config('access_'.hash('sha256',$token),json_encode(['client'=>$client,'userid'=>$user->id,
        'resource'=>$resource,'expires'=>$expires,'family'=>$familyid]),'webservice_trueagent');
    $transaction->allow_commit();
    $record=oauth::client($client);$record->lastused=time();oauth::save($record);
    echo json_encode(['access_token'=>$token,'refresh_token'=>$refresh,'token_type'=>'Bearer',
        'expires_in'=>$expires-time(),'refresh_token_expires_in'=>$family->expires-time(),'scope'=>'moodle']);
} catch (Throwable $error) {
    $fail();
} finally { $lock->release(); }
