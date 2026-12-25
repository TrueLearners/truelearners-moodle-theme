<?php
defined('MOODLE_INTERNAL') || die();
function local_tlsparks_extend_navigation_user_settings($navigation,$user,$usercontext,$course,$coursecontext){
    global $USER;
    if((int)$user->id===(int)$USER->id)$navigation->add('My Sparks',new moodle_url('/local/tlsparks/index.php'),navigation_node::TYPE_SETTING);
}
function local_tlsparks_before_footer(){
    global $USER,$PAGE;
    if(!isloggedin()||isguestuser()||!\local_tlsparks\local\awards::eligible((int)$USER->id))return '';
    if(in_array($PAGE->pagelayout,['login','popup','embedded','secure','maintenance','print'],true))return '';
    $step=(int)get_user_preferences('local_tlsparks_tour',0);
    if($step>=4)return '';
    $PAGE->requires->js(new moodle_url('/local/tlsparks/assets/widgets.js'));
    return html_writer::empty_tag('link',['rel'=>'stylesheet','href'=>(new moodle_url('/local/tlsparks/assets/widgets.css'))->out(false)]).
        html_writer::empty_tag('link',['rel'=>'stylesheet','href'=>(new moodle_url('/local/tlsparks/assets/sparks.css'))->out(false)]).
        \local_tlsparks\local\ui::mount('onboarding',['step'=>$step,'key'=>sesskey(),
            'url'=>(new moodle_url('/local/tlsparks/onboarding.php'))->out(false),
            'birthday'=>(new moodle_url('/local/tlsparks/birthday.php'))->out(false),
            'needsBirthday'=>get_user_preferences('local_tlsparks_dob','')==='']);
}

function local_tlsparks_pluginfile($course,$cm,$context,$filearea,$args,$forcedownload,array $options=[]){
 if($context->contextlevel!==CONTEXT_SYSTEM||$filearea!=='prize'||count($args)!==2)return false;
 require_login(null,false);if(isguestuser())return false;
 [$id,$name]=$args;
 $file=get_file_storage()->get_file($context->id,'local_tlsparks','prize',(int)$id,'/',$name);
 if(!$file||!$file->is_valid_image())return false;
 send_stored_file($file,0,0,$forcedownload,$options);
}
