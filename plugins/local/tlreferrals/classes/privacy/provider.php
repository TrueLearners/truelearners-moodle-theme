<?php
namespace local_tlreferrals\privacy;
defined('MOODLE_INTERNAL') || die();
final class provider implements \core_privacy\local\metadata\provider, \core_privacy\local\request\plugin\provider {
 public static function get_metadata(\core_privacy\local\metadata\collection $c): \core_privacy\local\metadata\collection {
  foreach(['code','inviter','rewarded','priority'] as $key)$c->add_user_preference('local_tlreferrals_'.$key,'privacy:metadata');return $c;
 }
 public static function get_contexts_for_userid(int $userid): \core_privacy\local\request\contextlist {
  $c=new \core_privacy\local\request\contextlist();$c->add_from_sql("SELECT c.id FROM {context} c WHERE c.contextlevel=:level AND EXISTS (SELECT 1 FROM {user_preferences} p WHERE p.userid=:uid AND p.name LIKE :prefix)",['level'=>CONTEXT_SYSTEM,'uid'=>$userid,'prefix'=>'local_tlreferrals_%']);return $c;
 }
 public static function export_user_data(\core_privacy\local\request\approved_contextlist $list){
  foreach($list->get_contexts() as $ctx)if($ctx->contextlevel===CONTEXT_SYSTEM){$data=[];foreach(['code','inviter','rewarded','priority'] as $k)$data[$k]=get_user_preferences('local_tlreferrals_'.$k,'',$list->get_user()->id);\core_privacy\local\request\writer::with_context($ctx)->export_data(['Referrals'],(object)$data);}
 }
 public static function delete_data_for_user(\core_privacy\local\request\approved_contextlist $list){foreach($list->get_contexts() as $ctx)if($ctx->contextlevel===CONTEXT_SYSTEM)foreach(['code','inviter','rewarded','priority'] as $k)unset_user_preference('local_tlreferrals_'.$k,$list->get_user()->id);}
 public static function delete_data_for_all_users_in_context(\context $context){global $DB;if($context->contextlevel===CONTEXT_SYSTEM)$DB->delete_records_list('user_preferences','name',array_map(fn($k)=>'local_tlreferrals_'.$k,['code','inviter','rewarded','priority']));}
}
