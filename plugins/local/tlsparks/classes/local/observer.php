<?php
namespace local_tlsparks\local;
defined('MOODLE_INTERNAL') || die();
final class observer {
 public static function completion(\core\event\course_module_completion_updated $event):void {
  $task=new \local_tlsparks\task\sync_user();$task->set_custom_data((object)['userid'=>(int)$event->relateduserid]);\core\task\manager::queue_adhoc_task($task,true);
 }
}
