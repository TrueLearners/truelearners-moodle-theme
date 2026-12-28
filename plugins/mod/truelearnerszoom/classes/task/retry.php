<?php
namespace mod_truelearnerszoom\task;
defined('MOODLE_INTERNAL') || die();
final class retry extends \core\task\scheduled_task {
 public function get_name(){return get_string('taskretry','truelearnerszoom');}
 public function execute(){global $DB;$DB->delete_records_select('truelearnerszoom_launch','expires < :now',['now'=>time()]);foreach($DB->get_records_select('truelearnerszoom_att',"status='Present' AND syncstatus <> 'synced' AND nextretry <= :now",['now'=>time()],'id','*',0,100) as $row)\mod_truelearnerszoom\local\attendance::deliver($row);}
}
