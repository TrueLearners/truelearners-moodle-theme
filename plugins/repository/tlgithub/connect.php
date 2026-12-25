<?php
// SPDX-License-Identifier: GPL-3.0-or-later
require_once(__DIR__.'/../../config.php');
require_login(null,false);require_capability('repository/tlgithub:view',context_system::instance());
if(isguestuser()||!is_https())throw new require_login_exception();
$repoid=required_param('repo_id',PARAM_INT);
$instance=$DB->get_record_sql('SELECT i.id FROM {repository_instances} i JOIN {repository} r ON r.id=i.typeid WHERE i.id=? AND r.type=?',[$repoid,'tlgithub']);
if(!$instance)throw new invalid_parameter_exception('Unknown GitHub repository instance');
$PAGE->set_context(context_system::instance());$PAGE->set_url('/repository/tlgithub/connect.php',['repo_id'=>$repoid]);$PAGE->set_pagelayout('popup');$PAGE->set_title('Connect GitHub releases');$PAGE->set_heading('Connect GitHub releases');
header('Cache-Control: no-store');
$message='';$connected=false;
if($_SERVER['REQUEST_METHOD']==='POST'){
    require_sesskey();$action=required_param('action',PARAM_ALPHA);
    if($action==='disconnect'){\repository_tlgithub\local\client::disconnect();unset($SESSION->tlgithubdevice);$message='GitHub disconnected from this Moodle account.';}
    if($action==='start'){
        $id=\repository_tlgithub\local\client::id();if(!preg_match('/^[A-Za-z0-9_.-]{5,100}$/D',$id))throw new moodle_exception('notconfigured','repository_tlgithub');
        $data=\repository_tlgithub\local\client::oauth('https://github.com/login/device/code',['client_id'=>$id]);
        if(empty($data['device_code'])||empty($data['user_code']))throw new moodle_exception('apifailed','repository_tlgithub');
        $SESSION->tlgithubdevice=(object)['userid'=>$USER->id,'repoid'=>$repoid,'clientid'=>$id,'device'=>$data['device_code'],'code'=>$data['user_code'],'expires'=>time()+min(900,(int)$data['expires_in']),'interval'=>max(5,(int)$data['interval']),'next'=>time()+max(5,(int)$data['interval'])];
    }
    if($action==='poll'){
        $d=$SESSION->tlgithubdevice??null;
        if(!$d||$d->userid!=$USER->id||$d->repoid!=$repoid||$d->expires<=time()||$d->clientid!==\repository_tlgithub\local\client::id()){unset($SESSION->tlgithubdevice);throw new invalid_parameter_exception('This connection request expired. Start again.');}
        if(time()<$d->next)$message='Please wait a few seconds before checking again.';
        else{
            $d->next=time()+$d->interval;
            $data=\repository_tlgithub\local\client::oauth('https://github.com/login/oauth/access_token',['client_id'=>$d->clientid,'device_code'=>$d->device,'grant_type'=>'urn:ietf:params:oauth:grant-type:device_code']);
            if(!empty($data['access_token'])){\repository_tlgithub\local\client::save($data);unset($SESSION->tlgithubdevice);$connected=true;$message='GitHub connected. You can now select a release ZIP in the file picker.';}
            elseif(($data['error']??'')==='authorization_pending')$message='Approve this connection on GitHub, then check again.';
            elseif(($data['error']??'')==='slow_down'){$d->interval+=5;$d->next=time()+$d->interval;$message='GitHub asked us to wait. Check again shortly.';}
            else{unset($SESSION->tlgithubdevice);$message='GitHub declined or expired the connection. Start again.';}
        }
    }
}
echo $OUTPUT->header(),'<main style="max-width:34rem;margin:2rem auto;padding:1.5rem;background:#fffdf5;border:1px solid #bfd0c5;border-radius:1.2rem;color:#123c35"><h1>Connect GitHub releases</h1><p>Connect the GitHub account that can access your repositories. For TrueLearners, choose the TL GitHub account. This connection only browses and downloads release ZIPs.</p>';
if($message)echo '<p role="status">',s($message),'</p>';
$d=$SESSION->tlgithubdevice??null;
if($d&&$d->userid==$USER->id&&$d->repoid==$repoid&&$d->expires>time()){
    echo '<p>Your one-time code: <strong>',s($d->code),'</strong></p><p>',html_writer::link('https://github.com/login/device','Continue to GitHub',['target'=>'_blank','rel'=>'noopener noreferrer']),'</p><form method="post"><input type="hidden" name="sesskey" value="',sesskey(),'"><button class="btn btn-primary" name="action" value="poll">I authorized GitHub — check connection</button></form>';
}else{
    echo '<form method="post"><input type="hidden" name="sesskey" value="',sesskey(),'"><button class="btn btn-primary" name="action" value="start">Connect GitHub</button>';
    if(\repository_tlgithub\local\client::connected())echo '<button class="btn btn-secondary" name="action" value="disconnect">Disconnect</button>';
    echo '</form>';
}
if($connected)echo '<script>try{if(window.opener&&window.opener.location.origin===location.origin){window.opener.M.core_filepicker.active_filepicker.list();window.close();}}catch{}</script>';
echo '</main>',$OUTPUT->footer();
