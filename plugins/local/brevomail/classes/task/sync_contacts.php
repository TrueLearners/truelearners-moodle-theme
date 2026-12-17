<?php
namespace local_brevomail\task;
defined('MOODLE_INTERNAL') || die();
final class sync_contacts extends \core\task\scheduled_task {
 public function get_name(){return 'Synchronize Moodle contacts with Brevo';}
 public function execute(){
  global $DB,$CFG;
  if (!get_config('local_brevomail','sync') || !($key=get_config('local_brevomail','apikey'))) return;
  require_once($CFG->libdir.'/filelib.php');
  $cursor=(int)get_config('local_brevomail','cursor');
  $users=$DB->get_records_select('user','id > ? AND deleted = 0 AND suspended = 0 AND confirmed = 1',[$cursor],'id','id,email',0,50);
  if (!$users) {set_config('cursor',0,'local_brevomail');return;}
  $client=new \curl();
  $client->setHeader(['api-key: '.$key,'Content-Type: application/json','Accept: application/json']);
  foreach($users as $user){
   if (!validate_email($user->email)) {set_config('cursor',$user->id,'local_brevomail');continue;}
   $body=['email'=>$user->email,'updateEnabled'=>true];
   $list=(int)get_config('local_brevomail','listid');
   if($list>0)$body['listIds']=[$list];
   $client->post('https://api.brevo.com/v3/contacts',json_encode($body),['CURLOPT_TIMEOUT'=>15,'CURLOPT_FOLLOWLOCATION'=>false]);
   $status=$client->get_info()['http_code'] ?? 0;
   if($status<200 || $status>=300)throw new \moodle_exception('error','local_brevomail');
   set_config('cursor',$user->id,'local_brevomail');
  }
 }
}
