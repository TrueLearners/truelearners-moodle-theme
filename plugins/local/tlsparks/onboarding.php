<?php
define('AJAX_SCRIPT',true);
require_once(__DIR__.'/../../config.php');
require_login(null,false);require_sesskey();
header('Content-Type: application/json');header('Cache-Control: no-store');
if($_SERVER['REQUEST_METHOD']!=='POST'||isguestuser()||!\local_tlsparks\local\awards::eligible((int)$USER->id)){
    http_response_code(403);echo json_encode(['error'=>'Unavailable']);exit;
}
$step=required_param('step',PARAM_INT);
$lock=\core\lock\lock_config::get_lock_factory('local_tlsparks')->get_lock('tour_'.$USER->id,5);
if(!$lock)throw new moodle_exception('locktimeout');
try{
    $current=(int)get_user_preferences('local_tlsparks_tour',0);
    if($current<4 && $step===$current+1){
        if($step===4)\local_tlsparks\local\ledger::post((int)$USER->id,50,'Completed welcome tour','onboarding:v1');
        set_user_preference('local_tlsparks_tour',$step);
        $current=$step;
    }
    echo json_encode(['step'=>$current,'complete'=>$current===4]);
}finally{$lock->release();}
