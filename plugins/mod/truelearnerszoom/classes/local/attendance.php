<?php
namespace mod_truelearnerszoom\local;
defined('MOODLE_INTERNAL') || die();
final class attendance {
 public static function record(object $a,object $cm,object $course,int $userid,string $session,string $source):object {
  global $DB,$CFG;
  $key=hash('sha256',$session);$lock=\core\lock\lock_config::get_lock_factory('mod_truelearnerszoom')->get_lock('attendance_'.$a->id.'_'.$userid.'_'.$key,5);if(!$lock)throw new \moodle_exception('locktimeout');
  try{$where=['activityid'=>$a->id,'userid'=>$userid,'sessionkey'=>$key];$row=$DB->get_record('truelearnerszoom_att',$where);$present=$source==='sdk'||(bool)get_config('mod_truelearnerszoom','nativepresent');
   if(!$row){$row=(object)($where+['status'=>$present?'Present':'Launch intent','source'=>$source,'syncstatus'=>$present?'pending':'noteligible','attempts'=>0,'nextretry'=>0,'lasterror'=>'','timecreated'=>time()]);$row->id=$DB->insert_record('truelearnerszoom_att',$row);}else if($present&&$row->status!=='Present'){$row->status='Present';$row->source=$source;$row->syncstatus='pending';$DB->update_record('truelearnerszoom_att',$row);}
   if($row->status==='Present'){require_once($CFG->dirroot.'/mod/truelearnerszoom/lib.php');truelearnerszoom_grade_item_update($a,(object)['userid'=>$userid,'rawgrade'=>100]);$completion=new \completion_info($course);$completion->set_module_viewed($cm,$userid);}return $row;
  }finally{$lock->release();}
 }
 public static function deliver(object $row):void {
  global $DB;
  if($row->status!=='Present'||$row->syncstatus==='synced'||!get_config('mod_truelearnerszoom','syncenabled'))return;
  $url=trim((string)get_config('mod_truelearnerszoom','webhook'));if($url==='')return;
  $lock=\core\lock\lock_config::get_lock_factory('mod_truelearnerszoom')->get_lock('sync_'.$row->id,1);if(!$lock)return;
  try{$row=$DB->get_record('truelearnerszoom_att',['id'=>$row->id],'*',MUST_EXIST);if($row->syncstatus==='synced')return;$a=$DB->get_record('truelearnerszoom',['id'=>$row->activityid],'*',MUST_EXIST);$user=$DB->get_record('user',['id'=>$row->userid,'deleted'=>0,'suspended'=>0],'*');if(!$user)return;$course=get_course($a->course);$headers=['Content-Type: application/json','Idempotency-Key: truelearners-attendance-'.$row->id];$name=(string)get_config('mod_truelearnerszoom','webhookheader');$secret=(string)get_config('mod_truelearnerszoom','webhooksecret');if($secret!==''&&preg_match('/^[A-Za-z0-9-]{1,64}$/D',$name)&&!preg_match('/[\r\n]/',$secret))$headers[]=$name.': '.$secret;
   try{$response=http::request($url,$headers,json_encode(['event_id'=>'truelearners-attendance-'.$row->id,'email'=>$user->email,'student_name'=>fullname($user),'course_id'=>$course->id,'course_name'=>$course->fullname,'activity_name'=>$a->name,'status'=>'Present','timestamp'=>gmdate('c',$row->timecreated)]));$ok=$response['status']>=200&&$response['status']<300;$error=$ok?'':'Webhook HTTP '.$response['status'];}catch(\Throwable $e){$ok=false;$error='Webhook delivery unavailable';}
   $row->attempts++;$row->syncstatus=$ok?'synced':'failed';$row->lasterror=$error;$row->nextretry=time()+min(86400,60*(2**min($row->attempts,10)));$DB->update_record('truelearnerszoom_att',$row);
  }finally{$lock->release();}
 }
}
