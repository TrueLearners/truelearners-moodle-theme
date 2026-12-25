<?php
// SPDX-License-Identifier: GPL-3.0-or-later
namespace local_tlsparks\privacy;
defined('MOODLE_INTERNAL') || die();
use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\userlist;
use core_privacy\local\request\approved_userlist;
final class provider implements \core_privacy\local\metadata\provider,
        \core_privacy\local\request\plugin\provider, \core_privacy\local\request\core_userlist_provider {
    public static function get_metadata(collection $collection): collection {
        return $collection->add_user_preference('local_tlsparks_dob','privacy:dob')->add_user_preference('local_tlsparks_tour','privacy:tour')->add_user_preference('local_tlsparks_birthdaymail','privacy:birthdaymail')->add_user_preference('local_tlsparks_migrated','privacy:migrated')->add_database_table('local_tlsparks_ledger',[
            'userid'=>'privacy:userid','amount'=>'privacy:amount','reason'=>'privacy:reason',
            'receipt'=>'privacy:receipt','timecreated'=>'privacy:timecreated'],'privacy:metadata:local_tlsparks_ledger');
    }
    public static function get_contexts_for_userid(int $userid): contextlist {
        $contexts=new contextlist();
        $contexts->add_from_sql('SELECT c.id FROM {context} c WHERE c.contextlevel=:level AND EXISTS
            (SELECT 1 FROM {local_tlsparks_ledger} l WHERE l.userid=:userid) OR (c.contextlevel=:preflevel AND EXISTS (SELECT 1 FROM {user_preferences} p WHERE p.userid=:prefuser AND p.name LIKE :prefix))',
            ['level'=>CONTEXT_SYSTEM,'userid'=>$userid,'preflevel'=>CONTEXT_SYSTEM,'prefuser'=>$userid,'prefix'=>'local_tlsparks_%']);
        return $contexts;
    }
    public static function get_users_in_context(userlist $userlist) {
        if($userlist->get_context()->contextlevel!==CONTEXT_SYSTEM)return;
        $userlist->add_from_sql('userid','SELECT DISTINCT userid FROM {local_tlsparks_ledger}',[]);
    }
    public static function export_user_data(approved_contextlist $contextlist) {
        global $DB;
        foreach($contextlist->get_contexts() as $context) {
            if($context->contextlevel!==CONTEXT_SYSTEM)continue;
            $rows=array_values($DB->get_records('local_tlsparks_ledger',['userid'=>$contextlist->get_user()->id],
                'timecreated,id','id,amount,reason,timecreated'));
            \core_privacy\local\request\writer::with_context($context)->export_data(['Sparks'],(object)['transactions'=>$rows,'birthdate'=>get_user_preferences('local_tlsparks_dob','',$contextlist->get_user()->id),'onboarding'=>get_user_preferences('local_tlsparks_tour',0,$contextlist->get_user()->id)]);
        }
    }
    public static function delete_data_for_all_users_in_context(\context $context) {
        global $DB;
        if($context->contextlevel===CONTEXT_SYSTEM){$DB->delete_records('local_tlsparks_ledger');$DB->delete_records_list('user_preferences','name',['local_tlsparks_tour','local_tlsparks_dob','local_tlsparks_birthdaymail','local_tlsparks_migrated']);}
    }
    public static function delete_data_for_user(approved_contextlist $contextlist) {
        global $DB;
        foreach($contextlist->get_contexts() as $context)if($context->contextlevel===CONTEXT_SYSTEM) {
            $DB->delete_records('local_tlsparks_ledger',['userid'=>$contextlist->get_user()->id]);
            foreach(['local_tlsparks_tour','local_tlsparks_dob','local_tlsparks_birthdaymail','local_tlsparks_migrated'] as $key)unset_user_preference($key,$contextlist->get_user()->id);
        }
    }
    public static function delete_data_for_users(approved_userlist $userlist) {
        global $DB;
        if($userlist->get_context()->contextlevel!==CONTEXT_SYSTEM)return;
        $DB->delete_records_list('local_tlsparks_ledger','userid',$userlist->get_userids());
        foreach($userlist->get_userids() as $id)foreach(['local_tlsparks_tour','local_tlsparks_dob','local_tlsparks_birthdaymail','local_tlsparks_migrated'] as $key)unset_user_preference($key,$id);
    }
}
