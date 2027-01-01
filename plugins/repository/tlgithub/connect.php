<?php
// SPDX-License-Identifier: GPL-3.0-or-later
require_once(__DIR__.'/../../config.php');
require_login(null,false);require_capability('repository/tlgithub:view',context_system::instance());
if(isguestuser()||!is_https())throw new require_login_exception('requireloginerror');
$repoid=required_param('repo_id',PARAM_INT);
$instance=$DB->get_record_sql('SELECT i.id FROM {repository_instances} i JOIN {repository} r ON r.id=i.typeid WHERE i.id=? AND r.type=?',[$repoid,'tlgithub']);
if(!$instance)throw new invalid_parameter_exception('Unknown GitHub repository instance');
$PAGE->set_context(context_system::instance());$PAGE->set_url('/repository/tlgithub/connect.php',['repo_id'=>$repoid]);$PAGE->set_pagelayout('popup');$PAGE->set_title('Connect GitHub releases');$PAGE->set_heading('Connect GitHub releases');
header('Cache-Control: no-store');$message='';$connected=false;$flow=optional_param('flow','',PARAM_ALPHANUM);
if($_SERVER['REQUEST_METHOD']==='POST'){
    require_sesskey();$action=required_param('action',PARAM_ALPHA);
    if($action==='disconnect'){\repository_tlgithub\local\client::disconnect();unset($SESSION->tlgithubflows);$message='GitHub disconnected from this Moodle account.';}
    if($action==='start'){$created=\repository_tlgithub\local\device_flow::start($repoid);$flow=$created['flow'];}
    if($action==='poll'){
        $result=\repository_tlgithub\local\device_flow::poll($flow,$repoid);$message=$result['message'];$connected=$result['status']==='connected';
        if(optional_param('ajax',0,PARAM_BOOL)){header('Content-Type: application/json');echo json_encode($result);exit;}
    }
}
$pending=\repository_tlgithub\local\device_flow::read($flow,$repoid);
$PAGE->requires->js(new moodle_url('/repository/tlgithub/connect.js',['v'=>2027010101]));
echo $OUTPUT->header(),'<main style="max-width:34rem;margin:2rem auto;padding:1.5rem;background:#fffdf5;border:1px solid #bfd0c5;border-radius:1.2rem;color:#123c35"><h1>Connect GitHub releases</h1><p>Authorize the GitHub account that has access to your repositories. For TrueLearners, select the TL account.</p><p role="status" id="github-status">',s($message),'</p>';
if($pending&&$pending->state==='pending'&&$pending->expires>time()){
    echo '<p>Your one-time code: <strong>',s($pending->code),'</strong></p><p>',html_writer::link('https://github.com/login/device','Continue to GitHub',['target'=>'_blank','rel'=>'noopener noreferrer']),'</p><form method="post" id="github-poll" data-interval="',(int)$pending->interval,'"><input type="hidden" name="sesskey" value="',sesskey(),'"><input type="hidden" name="repo_id" value="',$repoid,'"><input type="hidden" name="flow" value="',s($flow),'"><input type="hidden" name="action" value="poll"><button class="btn btn-primary">Check connection</button></form><p>Moodle checks automatically after you approve GitHub. Keep this window open.</p>';
}else{
    echo '<form method="post"><input type="hidden" name="sesskey" value="',sesskey(),'"><button class="btn btn-primary" name="action" value="start">Connect GitHub</button>';
    if(\repository_tlgithub\local\client::connected())echo '<button class="btn btn-secondary" name="action" value="disconnect">Disconnect</button>';
    echo '</form>';
}
if($connected)echo '<div id="github-connected"></div>';
echo '</main>',$OUTPUT->footer();
