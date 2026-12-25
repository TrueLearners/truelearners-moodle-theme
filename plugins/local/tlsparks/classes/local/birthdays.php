<?php
namespace local_tlsparks\local;
defined('MOODLE_INTERNAL') || die();
final class birthdays {
 public static function today(?object $user=null):string {
  $zone=class_exists('core_date')?\core_date::get_user_timezone_object($user):new \DateTimeZone('UTC');
  return (new \DateTimeImmutable('now',$zone))->format('Y-m-d');
 }
 public static function due(string $dob, string $today): bool {
  if(!preg_match('/^\d{4}-\d{2}-\d{2}$/D',$dob)||!preg_match('/^\d{4}-\d{2}-\d{2}$/D',$today))return false;
  $monthday=substr($dob,5);$year=(int)substr($today,0,4);
  if($monthday==='02-29'&&!checkdate(2,29,$year))$monthday='02-28';
  return $monthday===substr($today,5);
 }
 public static function claim(int $userid): bool {
  $dob=(string)get_user_preferences('local_tlsparks_dob','',$userid);
  global $DB;
  $user=$DB->get_record('user',['id'=>$userid],'id,timezone',MUST_EXIST);
  $today=self::today($user);
  if(!awards::eligible($userid)||!self::due($dob,$today))return false;
  ledger::post($userid,500,'Birthday celebration','birthday:'.substr($today,0,4));
  return true;
 }
 public static function notify(object $user): void {
  if(!get_config('local_tlsparks','birthdaymail')||!self::due((string)get_user_preferences('local_tlsparks_dob','',$user->id),self::today($user)))return;
  $lock=\core\lock\lock_config::get_lock_factory('local_tlsparks')->get_lock('birthdaymail_'.$user->id,2);
  if(!$lock)return;
  try{
   $year=substr(self::today($user),0,4);if((string)get_user_preferences('local_tlsparks_birthdaymail','',$user->id)===$year)return;
   $url=(new \moodle_url('/local/tlsparks/reward.php',['learner'=>(int)$user->id]))->out(false);
   $message="Happy birthday! Here’s something from TrueLearners.\n\nOpen your birthday surprise and collect 500 Sparks.\n".$url."\n\nSign in to your learner account to collect your gift.";
   if(email_to_user($user,\core_user::get_noreply_user(),'Happy birthday from TrueLearners!',$message))set_user_preference('local_tlsparks_birthdaymail',$year,$user->id);
  }finally{$lock->release();}
 }
}
