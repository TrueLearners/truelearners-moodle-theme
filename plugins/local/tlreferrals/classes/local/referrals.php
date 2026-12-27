<?php
namespace local_tlreferrals\local;
defined('MOODLE_INTERNAL') || die();
final class referrals {
 public static function code(int $userid): string {
  $code=(string)get_user_preferences('local_tlreferrals_code','',$userid);
  if($code!=='')return $code;
  $lock=\core\lock\lock_config::get_lock_factory('local_tlreferrals')->get_lock('code_'.$userid,5);
  if(!$lock)throw new \moodle_exception('locktimeout');
  try{$code=(string)get_user_preferences('local_tlreferrals_code','',$userid);
   if($code===''){$code=bin2hex(random_bytes(16));set_user_preference('local_tlreferrals_code',$code,$userid);}return $code;
  }finally{$lock->release();}
 }
 public static function owner(string $code): int {
  global $DB;
  if(!preg_match('/^[a-f0-9]{32}$/D',$code))return 0;
  $users=$DB->get_records_sql("SELECT u.id FROM {user} u JOIN {user_preferences} p ON p.userid=u.id WHERE p.name=:name AND p.value=:code AND u.deleted=0 AND u.suspended=0",['name'=>'local_tlreferrals_code','code'=>$code]);
  return count($users)===1?(int)reset($users)->id:0;
 }
 public static function registered(\core\event\user_created $event): void {
  global $SESSION;
  if(isloggedin()&&!isguestuser())return;
  $pending=$SESSION->tlreferral??null;
  if(!$pending||$pending->expires<time())return;
  $owner=self::owner($pending->code);
  if($owner&&$owner!==(int)$event->objectid)set_user_preference('local_tlreferrals_inviter',$owner,$event->objectid);
  unset($SESSION->tlreferral);
 }
 public static function qualify(int $userid): bool {
  global $DB;
  $inviter=(int)get_user_preferences('local_tlreferrals_inviter',0,$userid);
  if(!$inviter||$inviter===$userid||!\local_tlsparks\local\awards::eligible($userid))return false;
  $student=$DB->get_record('user',['id'=>$userid,'deleted'=>0,'suspended'=>0],'id,confirmed,email');
  $referrer=$DB->get_record('user',['id'=>$inviter,'deleted'=>0,'suspended'=>0],'id,confirmed,email');
  if(!$student||!$referrer||!$student->confirmed||!$referrer->confirmed||strtolower(trim($student->email))===strtolower(trim($referrer->email)))return false;
  $active=$DB->record_exists_sql("SELECT 1 FROM {user_enrolments} ue JOIN {enrol} e ON e.id=ue.enrolid JOIN {course} c ON c.id=e.courseid WHERE ue.userid=:uid AND ue.status=0 AND e.status=0 AND c.visible=1 AND (ue.timestart=0 OR ue.timestart<=:start) AND (ue.timeend=0 OR ue.timeend>:end)",['uid'=>$userid,'start'=>time(),'end'=>time()]);
  if(!$active)return false;
  $lock=\core\lock\lock_config::get_lock_factory('local_tlreferrals')->get_lock('claim_'.$userid,5);
  if(!$lock)return false;
  try{
   if(get_user_preferences('local_tlreferrals_rewarded',0,$userid))return true;
   $amount=(int)get_config('local_tlreferrals','amount');if($amount<1||$amount>1000000)$amount=100;
   $invitereligible=\local_tlsparks\local\awards::eligible($inviter);
   $entries=[
    ['userid'=>$userid,'amount'=>$amount,'reason'=>'Referral welcome reward','receipt'=>'referral:new:'.$userid],
   ];if($invitereligible)$entries[]=['userid'=>$inviter,'amount'=>$amount,'reason'=>'Referral enrollment reward','receipt'=>'referral:inviter:'.$userid];
   \local_tlsparks\local\ledger::batch($entries,function()use($DB,$userid,$inviter,$invitereligible){
   $cohort=(int)get_config('local_tlreferrals','prioritycohort');
   if($cohort && $DB->record_exists('cohort',['id'=>$cohort])){global $CFG;require_once($CFG->dirroot.'/cohort/lib.php');cohort_add_member($cohort,$userid);if($invitereligible)cohort_add_member($cohort,$inviter);}
   set_user_preference('local_tlreferrals_priority',1,$userid);if($invitereligible)set_user_preference('local_tlreferrals_priority',1,$inviter);
   set_user_preference('local_tlreferrals_rewarded',time(),$userid);
   });return true;
  }finally{$lock->release();}
 }
}
