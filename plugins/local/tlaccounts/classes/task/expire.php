<?php
namespace local_tlaccounts\task;
defined('MOODLE_INTERNAL') || die();
final class expire extends \core\task\scheduled_task {
 public function get_name(){return 'Expire remembered learning accounts';}
 public function execute(){foreach((array)get_config('local_tlaccounts') as $key=>$value){if(!str_starts_with($key,'browser_'))continue;$rows=json_decode($value,true)?:[];$valid=array_filter($rows,fn($r)=>($r['expires']??0)>time());if(!$valid)unset_config($key,'local_tlaccounts');else if(count($valid)!==count($rows))set_config($key,json_encode($valid),'local_tlaccounts');}}
}
