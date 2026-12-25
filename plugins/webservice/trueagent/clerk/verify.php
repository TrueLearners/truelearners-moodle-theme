<?php
// SPDX-License-Identifier: GPL-3.0-or-later
define('AJAX_SCRIPT',true);define('NO_DEBUG_DISPLAY',true);
require_once(__DIR__.'/../../../config.php');
use webservice_trueagent\local\clerk_identity;
header('Content-Type: application/json');header('Cache-Control: no-store');
try {
    if ($_SERVER['REQUEST_METHOD']!=='POST' || !is_https()) throw new invalid_parameter_exception('POST required');
    require_sesskey();
    if (!empty($_SERVER['HTTP_ORIGIN']) && $_SERVER['HTTP_ORIGIN']!==clerk_identity::origin()) throw new invalid_parameter_exception('Origin mismatch');
    $challenge=$SESSION->tlclerkchallenge??null;
    $nonce=required_param('nonce',PARAM_RAW_TRIMMED);
    if (!$challenge || $challenge->expires<=time() || !hash_equals($challenge->nonce,$nonce)) throw new invalid_parameter_exception('Expired sign-in');
    unset($SESSION->tlclerkchallenge);
    $identity=clerk_identity::verify(required_param('token',PARAM_RAW_TRIMMED));
    $link=clerk_identity::linked($identity->issuer,$identity->subject);
    if ($link && $link->active) {
        $user=$DB->get_record('user',['id'=>$link->userid,'deleted'=>0,'suspended'=>0,'confirmed'=>1],'*',MUST_EXIST);
        if (($user->auth??'')==='nologin' || !has_capability('webservice/trueagent:use',context_system::instance(),$user)) throw new invalid_parameter_exception('Account unavailable');
        if (isset($challenge->consent)) {
            echo json_encode(['linked'=>true]); exit;
        }
        if (isloggedin() && !isguestuser() && (int)$USER->id!==(int)$link->userid) throw new invalid_parameter_exception('Sign out of the other Moodle account first');
        if (!isloggedin() || isguestuser()) {
            if (!is_enabled_auth($user->auth)) throw new invalid_parameter_exception('Authentication disabled');
            complete_user_login($user);
            $SESSION->tlclerksignin=(object)['id'=>$link->id,'userid'=>$link->userid,'generation'=>$link->generation];
        }
        $url=clerk_identity::resume($link,$challenge->request);
    } else {
        $SESSION->tlclerkproof=(object)['issuer'=>$identity->issuer,'subject'=>$identity->subject,
            'nonce'=>bin2hex(random_bytes(32)),'request'=>$challenge->request,'expires'=>time()+600,
            'moodleid'=>isloggedin()&&!isguestuser()?$USER->id:0];
        if (isset($challenge->consent)) $SESSION->tlclerkproof->consent=$challenge->consent;
        $url=new moodle_url('/webservice/trueagent/clerk/link.php');
    }
    echo json_encode(['url'=>$url->out(false)]);
} catch (Throwable $error) {
    http_response_code(400);echo json_encode(['error'=>'Clerk verification failed. Restart sign-in or use Moodle login.']);
}
