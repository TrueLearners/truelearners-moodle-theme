<?php
require __DIR__.'/bootstrap.php';header('Content-Type: application/json');
try{tl_meeting_post();[[$activity,$cm,$course,$user,$role],$launch]=tl_meeting_auth();$action=required_param('action',PARAM_ALPHA);$parsed=\mod_truelearnerszoom\local\meeting::parse($activity->zoom_url);
 if($action==='join'){$data=\mod_truelearnerszoom\local\zoom::sdk($parsed,$role);$data['userName']=fullname($user);$data['userEmail']=$user->email;$data['leaveUrl']=(new moodle_url('/mod/truelearnerszoom/view.php',['id'=>$cm->id]))->out(false);echo json_encode($data);}
 else if($action==='attendance'){$source=required_param('source',PARAM_ALPHA);if($source!=='sdk')throw new invalid_parameter_exception('Invalid attendance source');$row=\mod_truelearnerszoom\local\attendance::record($activity,$cm,$course,$user->id,(string)$launch->id,'sdk');echo json_encode(['status'=>$row->status,'sync'=>'pending']);}
 else if($action==='native'){$url=$role?\mod_truelearnerszoom\local\zoom::start($parsed['number']):$parsed['url'];$row=\mod_truelearnerszoom\local\attendance::record($activity,$cm,$course,$user->id,(string)$launch->id,'native');echo json_encode(['url'=>$url,'status'=>$row->status]);}
 else throw new invalid_parameter_exception('Unknown action');
}catch(Throwable $error){http_response_code(403);echo json_encode(['error'=>'This meeting request could not be completed. Return to your course or contact your tutor.']);}
