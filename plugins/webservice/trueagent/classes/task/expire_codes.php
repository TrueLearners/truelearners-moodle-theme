<?php
namespace webservice_trueagent\task;
defined('MOODLE_INTERNAL') || die();
final class expire_codes extends \core\task\scheduled_task {
 public function get_name(){return 'Expire TrueAgent OAuth codes';}
 public function execute(){
  global $CFG;
  $folder=$CFG->dataroot.'/webservice_trueagent/uploads';
  foreach(glob($folder.'/*.json')?:[] as $file){
   $record=json_decode(file_get_contents($file));
   if($record && $record->expires<time() && $record->state!=='installing' && preg_match('/^[a-f0-9]{48}$/D',$record->id)){
    $zip=$folder.'/'.$record->id.'.zip';if(is_file($zip))unlink($zip);unlink($file);
   }
  }
  foreach((array)get_config('webservice_trueagent') as $key=>$value){
   if(str_starts_with($key,'client_')){
    $client=json_decode($value);
    if($client && $client->source==='dynamic' && !empty($client->enabled) && ($client->lastused??$client->created)<time()-30*DAYSECS)unset_config($key,'webservice_trueagent');
   }
   if(str_starts_with($key,'code_') || str_starts_with($key,'access_') || str_starts_with($key,'refresh_') || str_starts_with($key,'family_')){
    $code=json_decode($value);
    if(!$code||$code->expires<time())unset_config($key,'webservice_trueagent');
   }
  }
 }
}
