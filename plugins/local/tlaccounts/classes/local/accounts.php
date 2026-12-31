<?php
namespace local_tlaccounts\local;
defined('MOODLE_INTERNAL') || die();
final class accounts {
 public static function browser(bool $create=false): string {
  $id=$_COOKIE['TLSwitch']??'';
  if(preg_match('/^[a-f0-9]{64}$/D',$id)&&!$create)return $id;
  if(!$create)return '';
  if(!preg_match('/^[a-f0-9]{64}$/D',$id))$id=bin2hex(random_bytes(32));
  global $CFG;
  setcookie('TLSwitch',$id,['expires'=>time()+31536000,'path'=>parse_url($CFG->wwwroot,PHP_URL_PATH)?:'/','secure'=>true,'httponly'=>true,'samesite'=>'Lax']);
  $_COOKIE['TLSwitch']=$id;return $id;
 }
 public static function key(): string{return 'browser_'.hash('sha256',self::browser());}
 public static function records(): array {
  if(self::browser()==='')return [];
  $value=json_decode((string)get_config('local_tlaccounts',self::key()),true)?:[];
  return array_filter($value,fn($row)=>($row['expires']??0)>time());
 }
 public static function loggedin(\core\event\user_loggedin $event): void {
  global $DB,$SESSION;
  if(!empty($SESSION->tlswitching)||!empty($GLOBALS['tl_account_transition']))return;
  try{$SESSION->tlauthenticated=true;self::remember((int)$event->userid);}catch(\Throwable $error){error_log('Learning accounts could not remember this login');}finally{unset($SESSION->tlauthenticated);}
 }
 public static function remember(int $userid): void {
  global $DB,$USER;
  if((int)$USER->id!==$userid||!isloggedin()||isguestuser())throw new \invalid_parameter_exception('Current authenticated account required');
  self::browser(true);
  $user=$DB->get_record('user',['id'=>$userid],'id,password,auth',MUST_EXIST);
  $rows=self::records();if(isset($rows[$user->id])&&empty($GLOBALS['SESSION']->tlauthenticated))return;
  $rows[$user->id]=['userid'=>(int)$user->id,'expires'=>time()+31536000,'authuntil'=>time()+604800,
   'fingerprint'=>hash('sha256',$user->password.'|'.$user->auth)];
  if(count($rows)>8)$rows=array_slice($rows,-8,null,true);
  set_config(self::key(),json_encode($rows),'local_tlaccounts');
 }
 public static function loggedout(\core\event\user_loggedout $event): void {
  global $SESSION;
  if(!empty($SESSION->tladdingaccount)||!empty($SESSION->tlswitching)||!empty($GLOBALS['tl_account_transition']))return;
  if(self::browser()!==''){$rows=self::records();$uid=(int)($event->userid??($GLOBALS['USER']->id??0));if(isset($rows[$uid]))$rows[$uid]['authuntil']=0;set_config(self::key(),json_encode($rows),'local_tlaccounts');}
 }
 public static function switchto(int $userid): void {
  global $DB,$SESSION;
  $rows=self::records();$proof=$rows[$userid]??null;
  $user=$DB->get_record('user',['id'=>$userid,'deleted'=>0,'suspended'=>0,'confirmed'=>1]);
  if(!$proof||($proof['authuntil']??0)<=time()||!$user||isguestuser($user)||$user->auth==='nologin'||!is_enabled_auth($user->auth)||!hash_equals($proof['fingerprint'],hash('sha256',$user->password.'|'.$user->auth)))throw new \invalid_parameter_exception('Sign in to this account again');
  $auth=get_auth_plugin($user->auth);
  if(!empty($auth->config->expiration)&&$auth->config->expiration==1&&(int)$auth->password_expire($user->username)<0)throw new \invalid_parameter_exception('Sign in again');
  $GLOBALS['tl_account_transition']=true;$SESSION->tlswitching=true;
  try{complete_user_login($user);}finally{unset($SESSION->tlswitching,$GLOBALS['tl_account_transition']);}
 }
}
