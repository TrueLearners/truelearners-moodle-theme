<?php
// SPDX-License-Identifier: GPL-3.0-or-later
require_once(__DIR__.'/../../config.php');
use webservice_trueagent\local\clerk_identity;
use webservice_trueagent\local\oauth;
require_login(null,false);
if (isguestuser() || !is_https()) throw new moodle_exception('nopermissions','error','','Account management');
$PAGE->set_context(context_system::instance());$PAGE->set_url('/webservice/trueagent/account.php');
$PAGE->set_title('TrueAgent connections');$PAGE->set_heading('Your accounts and connections');
if ($_SERVER['REQUEST_METHOD']==='POST') {
    require_sesskey();
    $id=required_param('family',PARAM_RAW_TRIMMED);
    if (!preg_match('/^[a-f0-9]{48}$/D',$id)) throw new invalid_parameter_exception('Invalid connection');
    $lock=\core\lock\lock_config::get_lock_factory('webservice_trueagent')->get_lock('family_'.$id,3);
    if (!$lock) throw new invalid_parameter_exception('Connection busy; retry.');
    try {
        $grant=oauth::stored('family_'.$id);
        if (!$grant || (int)$grant->userid!==(int)$USER->id) throw new invalid_parameter_exception('Connection not found');
        $grant->revoked=true;set_config('family_'.$id,json_encode($grant),'webservice_trueagent');
    } finally {$lock->release();}
    redirect($PAGE->url,'Connection revoked. Its access and refresh tokens no longer work.');
}
$link=$DB->get_record('trueagent_clerk_links',['userid'=>$USER->id]);
echo $OUTPUT->header(),'<main class="container py-4"><h1>Your TrueAgent connections</h1><p>Moodle account: <strong>',s(fullname($USER)),
    '</strong> (',s($USER->username),'). Moodle controls your current permissions.</p><h2>Clerk identity link</h2>';
if ($link && $link->active) {
    echo '<p>Linked to <strong>',s($link->clerkid),'</strong> at ',s($link->issuer),'.</p>',
        '<p>A Clerk session establishes identity; this verified account link connects it to Moodle. Each application below has a separate Moodle OAuth grant.</p>',
        '<form method="post" action="',(new moodle_url('/webservice/trueagent/clerk/unlink.php'))->out(),'"><input type="hidden" name="sesskey" value="',sesskey(),
        '"><input type="hidden" name="confirm" value="1"><button class="btn btn-secondary">Disconnect Clerk and revoke its connections</button></form>';
} else if (clerk_identity::ready()) {
    echo '<p>No active Clerk link.</p>',html_writer::link(new moodle_url('/webservice/trueagent/clerk.php'),'Connect your Clerk account',['class'=>'btn btn-primary']);
} else echo '<p>Clerk sign-in is not enabled by the administrator. Your Moodle login and existing connections remain available.</p>';
echo '<h2>MCP application connections</h2><p>Expiry comes from Moodle grants, independently of the short-lived Clerk session.</p><div class="table-responsive" style="max-width:100%;overflow-x:auto">';
$table=new html_table();$table->head=['Application','Authentication','Created','Expires','Status','Action'];
foreach ((array)get_config('webservice_trueagent') as $key=>$value) {
    if (!preg_match('/^family_([a-f0-9]{48})$/D',$key,$match)) continue;
    $grant=json_decode($value);
    if (!$grant || (int)$grant->userid!==(int)$USER->id) continue;
    $client=oauth::client($grant->client);
    $active=empty($grant->revoked) && $grant->expires>time() && clerk_identity::grant_allowed($grant) && $client && !empty($client->enabled);
    $button='<form method="post"><input type="hidden" name="sesskey" value="'.sesskey().'">'.
        '<input type="hidden" name="family" value="'.s($match[1]).'"><button class="btn btn-secondary">Revoke connection</button></form>';
    $table->data[]=[s($client->client_name??'MCP application'),empty($grant->clerklink)?'Moodle':'Clerk-linked Moodle',
        isset($grant->created)?s(userdate($grant->created)):'Not recorded',s(userdate($grant->expires)),$active?'Active':'Expired or revoked',$active?$button:'—'];
}
echo html_writer::table($table),'</div><p>Legacy manually created web-service tokens are managed separately in Moodle token settings.</p></main>',$OUTPUT->footer();
