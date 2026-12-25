<?php
namespace local_tlaccounts\privacy;
defined('MOODLE_INTERNAL') || die();
final class provider implements \core_privacy\local\metadata\provider, \core_privacy\local\request\plugin\provider {
 public static function get_metadata(\core_privacy\local\metadata\collection $c): \core_privacy\local\metadata\collection {return $c->add_database_table('config_plugins',['value'=>'privacy:metadata'],'privacy:metadata');}
 private static function rows(int $userid):array {$found=[];foreach((array)get_config('local_tlaccounts') as $k=>$v)if(str_starts_with($k,'browser_')){$rows=json_decode($v,true)?:[];if(isset($rows[$userid]))$found[$k]=$rows;}return $found;}
 public static function get_contexts_for_userid(int $userid): \core_privacy\local\request\contextlist {$c=new \core_privacy\local\request\contextlist();if(self::rows($userid))$c->add_system_context();return $c;}
 public static function export_user_data(\core_privacy\local\request\approved_contextlist $list){foreach($list->get_contexts() as $ctx)if($ctx->contextlevel===CONTEXT_SYSTEM){$out=[];foreach(self::rows($list->get_user()->id) as $rows)$out[]=['expires'=>$rows[$list->get_user()->id]['expires']];\core_privacy\local\request\writer::with_context($ctx)->export_data(['Remembered accounts'],(object)['sessions'=>$out]);}}
 public static function delete_data_for_user(\core_privacy\local\request\approved_contextlist $list){foreach($list->get_contexts() as $ctx)if($ctx->contextlevel===CONTEXT_SYSTEM)foreach(self::rows($list->get_user()->id) as $key=>$rows){unset($rows[$list->get_user()->id]);if($rows)set_config($key,json_encode($rows),'local_tlaccounts');else unset_config($key,'local_tlaccounts');}}
 public static function delete_data_for_all_users_in_context(\context $context){if($context->contextlevel===CONTEXT_SYSTEM)foreach((array)get_config('local_tlaccounts') as $k=>$v)if(str_starts_with($k,'browser_'))unset_config($k,'local_tlaccounts');}
}
