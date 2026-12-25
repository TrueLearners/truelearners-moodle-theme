<?php
namespace repository_tlgithub\privacy;
defined('MOODLE_INTERNAL') || die();
final class provider implements \core_privacy\local\metadata\provider,\core_privacy\local\request\plugin\provider {
    public static function get_metadata(\core_privacy\local\metadata\collection $c):\core_privacy\local\metadata\collection{
        return $c->add_user_preference('repository_tlgithub_token','privacy:metadata:preference')->add_external_location_link('github',['token'=>'privacy:metadata:github:token','repository'=>'privacy:metadata:github:repository'],'privacy:metadata:github');
    }
    public static function get_contexts_for_userid(int $userid):\core_privacy\local\request\contextlist{$c=new \core_privacy\local\request\contextlist();if(get_user_preferences('repository_tlgithub_token','',$userid)!=='')$c->add_system_context();return $c;}
    public static function export_user_data(\core_privacy\local\request\approved_contextlist $list){foreach($list->get_contexts() as $ctx)if($ctx->contextlevel===CONTEXT_SYSTEM)\core_privacy\local\request\writer::with_context($ctx)->export_data(['GitHub connection'],(object)['connected'=>get_user_preferences('repository_tlgithub_token','',$list->get_user()->id)!=='']);}
    public static function delete_data_for_user(\core_privacy\local\request\approved_contextlist $list){foreach($list->get_contexts() as $ctx)if($ctx->contextlevel===CONTEXT_SYSTEM)unset_user_preference('repository_tlgithub_token',$list->get_user()->id);}
    public static function delete_data_for_all_users_in_context(\context $context){global $DB;if($context->contextlevel===CONTEXT_SYSTEM)$DB->delete_records('user_preferences',['name'=>'repository_tlgithub_token']);}
}
