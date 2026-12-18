<?php
// SPDX-License-Identifier: GPL-3.0-or-later
require_once(__DIR__.'/../../config.php');
require_once($CFG->dirroot.'/webservice/lib.php');
use webservice_trueagent\local\oauth;
use webservice_trueagent\local\clerk_identity;
if (!is_https() || !get_config('webservice_trueagent','enabled')) throw new moodle_exception('nopermissions','error','','MCP');
$client=required_param('client_id',PARAM_RAW_TRIMMED);
$redirect=required_param('redirect_uri',PARAM_RAW_TRIMMED);
$challenge=required_param('code_challenge',PARAM_RAW_TRIMMED);
$state=optional_param('state','',PARAM_RAW_TRIMMED);
$method=optional_param('code_challenge_method','',PARAM_RAW_TRIMMED);
$resource=optional_param('resource','',PARAM_RAW_TRIMMED);
$record=oauth::resolve($client,$redirect);
// Never redirect to an unvalidated client callback, even for an OAuth error.
if (!$record || strlen($state)>4096) throw new invalid_parameter_exception('Invalid or disabled OAuth client or redirect.');
$respond=static function(array $params) use ($redirect,$state): never {
    redirect(new moodle_url($redirect,$params+['state'=>$state,'iss'=>oauth::issuer()])); exit;
};
if (optional_param('response_type','',PARAM_RAW_TRIMMED)!=='code') $respond(['error'=>'unsupported_response_type']);
if ($method!=='S256' || !preg_match('/^[a-zA-Z0-9_-]{43}$/D',$challenge) || $resource!==oauth::resource()) $respond(['error'=>'invalid_request']);
$scope=optional_param('scope','moodle',PARAM_RAW_TRIMMED);
if ($scope!=='' && $scope!=='moodle') $respond(['error'=>'invalid_scope']);
$PAGE->set_context(context_system::instance());
$PAGE->set_url(new moodle_url('/webservice/trueagent/authorize.php',[
    'client_id'=>$client,'redirect_uri'=>$redirect,'code_challenge'=>$challenge,'state'=>$state,
    'code_challenge_method'=>$method,'resource'=>$resource,'response_type'=>'code','scope'=>'moodle']));
$via=optional_param('via_clerk','',PARAM_RAW_TRIMMED);
if ($via!=='') $PAGE->set_url(new moodle_url($PAGE->url,['via_clerk'=>$via]));
$PAGE->set_heading('Continue to Moodle');
$PAGE->set_title('Continue to Moodle');
if (clerk_identity::ready() && (!isloggedin() || isguestuser()) &&
        optional_param('login','',PARAM_RAW_TRIMMED)!=='moodle' && $via==='') {
    $request=clerk_identity::request($PAGE->url->out(false));
    echo $OUTPUT->header(),'<main class="container py-4"><h1>Connect to TrueLearners</h1>',
        '<p>Choose your sign-in method. Moodle permissions apply either way.</p>',
        html_writer::link(new moodle_url('/webservice/trueagent/clerk.php',['request'=>$request]),'Continue with Clerk',['class'=>'btn btn-primary']),
        ' ',html_writer::link(new moodle_url($PAGE->url,['login'=>'moodle']),'Continue with Moodle',['class'=>'btn btn-secondary']),
        '</main>',$OUTPUT->footer();
    exit;
}
if (optional_param('login','',PARAM_RAW_TRIMMED)==='moodle') $PAGE->set_url(new moodle_url($PAGE->url,['login'=>'moodle']));
// Store the full OAuth URL before Moodle redirects to its own login/SSO.
require_login(null,false);
if (isguestuser() || !has_capability('webservice/trueagent:use',context_system::instance())) $respond(['error'=>'access_denied']);
$clerkproof=$SESSION->tlclerksignin??null;
if ($clerkproof && ((int)$clerkproof->userid!==(int)$USER->id ||
        !clerk_identity::grant_allowed((object)['clerklink'=>$clerkproof->id,'clerkversion'=>$clerkproof->generation,'userid'=>$USER->id]))) {
    $respond(['error'=>'access_denied']);
}
if ($via!=='') {
    $proof=$SESSION->tlclerkactive??null;
    if (!$proof || $proof->request!==$via || $proof->expires<=time() || (int)$proof->userid!==(int)$USER->id ||
            !clerk_identity::grant_allowed((object)['clerklink'=>$proof->id,'clerkversion'=>$proof->generation,'userid'=>$USER->id])) {
        $respond(['error'=>'access_denied']);
    }
    $clerkproof=$proof;
}
if ($_SERVER['REQUEST_METHOD']==='POST') {
    require_sesskey();
    if (optional_param('deny',0,PARAM_BOOL)) $respond(['error'=>'access_denied']);
    $service=$DB->get_record('external_services',['shortname'=>'truelearners_mcp','enabled'=>1], '*',MUST_EXIST);
    $transaction=$DB->start_delegated_transaction();
    if (!$DB->record_exists('external_services_users',['externalserviceid'=>$service->id,'userid'=>$USER->id])) {
        $DB->insert_record('external_services_users',(object)['externalserviceid'=>$service->id,'userid'=>$USER->id,
            'iprestriction'=>'','validuntil'=>0,'timecreated'=>time()]);
    }
    $code=bin2hex(random_bytes(32));
    set_config('code_'.hash('sha256',$code),json_encode(['userid'=>$USER->id,'client'=>$client,'redirect'=>$redirect,
        'challenge'=>$challenge,'resource'=>$resource,'expires'=>time()+120,
        'clerklink'=>$clerkproof?(int)$clerkproof->id:0,'clerkversion'=>$clerkproof?$clerkproof->generation:'']),'webservice_trueagent');
    $transaction->allow_commit();
    $record->lastused=time(); oauth::save($record);
    if ($via!=='') {unset($SESSION->tlclerkactive,$SESSION->tlclerkrequests[$via]);}
    $respond(['code'=>$code]);
}
echo $OUTPUT->header(),'<p>',html_writer::link(new moodle_url('/webservice/trueagent/account.php'),'Manage your accounts and connections'),'</p><h2>Connect ',s($record->client_name),' to your Moodle account</h2><p>Signed in as ',s(fullname($USER)),
    '. This connection uses your current Moodle permissions. Administrators can administer the site; teachers and students keep their existing course permissions. No additional role is granted.</p>',
    '<p>The application may read, change or delete data when your Moodle account permits it. Only continue if you trust this application.</p>',
    '<form method="post" action="',$PAGE->url->out(),'"><input type="hidden" name="sesskey" value="',sesskey(),
    '"><button class="btn btn-primary" name="approve" value="1">Continue to Moodle</button> ',
    '<button class="btn btn-secondary" name="deny" value="1">Cancel</button></form>',$OUTPUT->footer();
