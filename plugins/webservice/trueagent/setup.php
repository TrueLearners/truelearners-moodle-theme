<?php
require_once(__DIR__.'/../../config.php');
require_once($CFG->libdir.'/adminlib.php');
require_once($CFG->dirroot.'/webservice/lib.php');
require_login();
require_capability('moodle/site:config',context_system::instance());
$PAGE->set_context(context_system::instance());
$PAGE->set_url('/webservice/trueagent/setup.php');
$PAGE->set_title('MCP service setup');
$PAGE->set_heading('MCP service setup');
if ($_SERVER['REQUEST_METHOD']==='POST') {
    require_sesskey();
    $service=$DB->get_record('external_services',['shortname'=>'truelearners_mcp']);
    if (!$service) {
        $service=(object)['name'=>'TrueAgent MCP','shortname'=>'truelearners_mcp','enabled'=>1,
            'restrictedusers'=>1,'requiredcapability'=>'','downloadfiles'=>0,'uploadfiles'=>0,'timecreated'=>time(),'timemodified'=>time()];
        $service->id=$DB->insert_record('external_services',$service);
    }
    foreach ($DB->get_records('external_functions',null,'name','id,name') as $function) {
        if (!$DB->record_exists('external_services_functions',['externalserviceid'=>$service->id,'functionname'=>$function->name])) {
            $DB->insert_record('external_services_functions',(object)['externalserviceid'=>$service->id,'functionname'=>$function->name]);
        }
    }
    redirect(new moodle_url('/admin/settings.php',['section'=>'webservice_trueagent']),'Registered functions synchronized.');
}
echo $OUTPUT->header(),'<p>This adds every registered external Moodle function to the dedicated MCP service. Each call still runs as the connected Moodle user and checks native capabilities.</p>',
    '<form method="post"><input type="hidden" name="sesskey" value="',sesskey(),'"><button class="btn btn-primary">Synchronize service functions</button></form>',$OUTPUT->footer();
