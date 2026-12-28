<?php
// Deploy outside Moodle, on the same server. No secrets belong in the document root.
$root=getenv('TRUELEARNERS_MOODLE_ROOT');
if(!$root&&is_file(dirname(__DIR__,3).'/config.php'))$root=dirname(__DIR__,3);
if(!$root||!is_file(rtrim($root,'/').'/config.php')){http_response_code(503);exit('Meeting service is not configured.');}
define('CLI_SCRIPT',true);require_once(rtrim($root,'/').'/config.php');
header('Cache-Control: no-store');header('Referrer-Policy: no-referrer');header('X-Content-Type-Options: nosniff');
header('Cross-Origin-Opener-Policy: same-origin');header('Cross-Origin-Embedder-Policy: require-corp');
header('Permissions-Policy: camera=(self), microphone=(self), display-capture=(self)');
$expected=parse_url(\mod_truelearnerszoom\local\meeting::appurl());
if(empty($_SERVER['HTTPS'])||$_SERVER['HTTPS']==='off'||strcasecmp($_SERVER['HTTP_HOST']??'',$expected['host'].(isset($expected['port'])?':'.$expected['port']:''))!==0){http_response_code(400);exit('Use the configured HTTPS meeting app.');}
function tl_meeting_auth():array {
 global $DB;
 $cookie=$_COOKIE['TLMeeting']??'';if(!preg_match('/^[a-f0-9]{64}$/D',$cookie))throw new moodle_exception('requireloginerror','error');
 $row=$DB->get_record('truelearnerszoom_launch',['sessionhash'=>hash('sha256',$cookie)]);if(!$row||$row->expires<time())throw new moodle_exception('requireloginerror','error');
 return [\mod_truelearnerszoom\local\meeting::access($row->activityid,$row->userid),$row];
}
function tl_meeting_post():void {
 $origin='https://'.($_SERVER['HTTP_HOST']??'');
 if($_SERVER['REQUEST_METHOD']!=='POST'||!hash_equals($origin,$_SERVER['HTTP_ORIGIN']??'')||($_SERVER['HTTP_X_TL_REQUEST']??'')!=='meeting')throw new moodle_exception('invalidsesskey','error');
}
