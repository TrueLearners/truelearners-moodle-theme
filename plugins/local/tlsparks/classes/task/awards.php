<?php
namespace local_tlsparks\task;
defined('MOODLE_INTERNAL') || die();
final class awards extends \core\task\scheduled_task {
    public function get_name(){return 'Synchronize Sparks awards';}
    public function execute(){
        global $DB;
        $users=$DB->get_recordset_sql("SELECT DISTINCT u.* FROM {user} u JOIN {role_assignments} ra ON ra.userid=u.id
            JOIN {role} r ON r.id=ra.roleid WHERE r.archetype='student' AND u.deleted=0 AND u.suspended=0");
        try {foreach($users as $user){
            try {\local_tlsparks\local\awards::synchronize((int)$user->id);\local_tlsparks\local\birthdays::notify($user);}
            catch(\Throwable $e){mtrace('Sparks synchronization needs administrator review for user '.(int)$user->id);}
        }}finally{$users->close();}
    }
}
