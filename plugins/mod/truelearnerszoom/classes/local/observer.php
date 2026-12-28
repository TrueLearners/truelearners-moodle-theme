<?php
namespace mod_truelearnerszoom\local;
defined('MOODLE_INTERNAL') || die();
final class observer {public static function logout(\core\event\user_loggedout $event):void{global $DB;$DB->delete_records('truelearnerszoom_launch',['userid'=>$event->userid]);}}
