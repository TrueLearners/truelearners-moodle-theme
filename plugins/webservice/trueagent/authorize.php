<?php
require_once(__DIR__.'/../../config.php');
require_once($CFG->dirroot.'/webservice/lib.php');
require_login();
if (isguestuser() || !is_https() || !get_config('webservice_trueagent','enabled')) {
    throw new moodle_exception('nopermissions','error','','MCP');
}
$client=required_param('client_id',PARAM_ALPHANUMEXT);
$redirect=required_param('redirect_uri',PARAM_URL);
$challenge=required_param('code_challenge',PARAM_RAW_TRIMMED);
$state=required_param('state',PARAM_RAW_TRIMMED);
$method=required_param('code_challenge_method',PARAM_ALPHAEXT);
$resource=required_param('resource',PARAM_URL);
$expected=(new moodle_url('/webservice/trueagent/server.php'))->out(false);
$approved=false;
foreach (preg_split('/\R/',(string)get_config('webservice_trueagent','oauthclients')) as $line) {
    $parts=array_map('trim',explode('|',$line,2));
    if ($parts===[$client,$redirect] && str_starts_with($redirect,'https://')) $approved=true;
}
if (!$approved || $method!=='S256' || !preg_match('/^[a-zA-Z0-9_-]{43}$/D',$challenge) || $resource!==$expected) {
    throw new invalid_parameter_exception('Invalid OAuth client, resource or redirect.');
}
$PAGE->set_context(context_system::instance());
$PAGE->set_url(new moodle_url('/webservice/trueagent/authorize.php',[
    'client_id'=>$client,'redirect_uri'=>$redirect,'code_challenge'=>$challenge,'state'=>$state,
    'code_challenge_method'=>$method,'resource'=>$resource]));
$PAGE->set_heading('Connect Moodle');
$PAGE->set_title('Connect Moodle');
if ($_SERVER['REQUEST_METHOD']==='POST') {
    require_sesskey();
    require_capability('webservice/trueagent:use',context_system::instance());
    $service=$DB->get_record('external_services',['shortname'=>'truelearners_mcp','enabled'=>1], '*',MUST_EXIST);
    if (!$DB->record_exists('external_services_users',['externalserviceid'=>$service->id,'userid'=>$USER->id])) {
        $DB->insert_record('external_services_users',(object)['externalserviceid'=>$service->id,'userid'=>$USER->id,
            'iprestriction'=>'','validuntil'=>0,'timecreated'=>time()]);
    }
    $code=bin2hex(random_bytes(32));
    set_config('code_'.hash('sha256',$code),json_encode(['userid'=>$USER->id,'client'=>$client,'redirect'=>$redirect,
        'challenge'=>$challenge,'resource'=>$resource,'expires'=>time()+120]),'webservice_trueagent');
    redirect(new moodle_url($redirect,['code'=>$code,'state'=>$state]));
}
echo $OUTPUT->header(),'<p>Connect ',s($client),' to Moodle as ',s(fullname($USER)),
    '. Tools run with your Moodle permissions. This connection can change or delete data when your account has those capabilities.</p>',
    '<form method="post" action="',$PAGE->url->out(),'"><input type="hidden" name="sesskey" value="',sesskey(),
    '"><button class="btn btn-primary">Authorize connection</button></form>',$OUTPUT->footer();
