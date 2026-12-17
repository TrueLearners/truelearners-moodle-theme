<?php
namespace webservice_trueagent\task;
defined('MOODLE_INTERNAL') || die();
final class expire_codes extends \core\task\scheduled_task {
 public function get_name(){return 'Expire TrueAgent OAuth codes';}
 public function execute(){
  foreach((array)get_config('webservice_trueagent') as $key=>$value){
   if(str_starts_with($key,'code_')){
    $code=json_decode($value);
    if(!$code||$code->expires<time())unset_config($key,'webservice_trueagent');
   }
  }
 }
}
