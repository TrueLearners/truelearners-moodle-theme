<?php
// SPDX-License-Identifier: GPL-3.0-or-later
namespace local_tlsparks\local;
defined('MOODLE_INTERNAL') || die();
final class awards {
    public static function eligible(int $userid): bool {
        global $DB;
        if (is_siteadmin($userid)) return false;
        return $DB->record_exists_sql("SELECT 1 FROM {role_assignments} ra JOIN {role} r ON r.id=ra.roleid
            WHERE ra.userid=:uid AND r.archetype='student' AND NOT EXISTS (SELECT 1 FROM {role_assignments} staff JOIN {role} sr ON sr.id=staff.roleid WHERE staff.userid=ra.userid AND sr.archetype IN ('teacher','editingteacher','manager','coursecreator'))",['uid'=>$userid]);
    }
    public static function synchronize(int $userid): void {
        global $DB;
        $oldtheme=get_config('theme_truelearners','version');
        if($oldtheme && (int)$oldtheme<2026121811)return;
        if (!self::eligible($userid)) return;
        // Stable completion receipts preserve awards when activities are reopened.
        $sql="SELECT c.id,c.coursemoduleid FROM {course_modules_completion} c
            JOIN {course_modules} cm ON cm.id=c.coursemoduleid
            WHERE c.userid=:uid AND c.completionstate IN (1,2) AND cm.deletioninprogress=0";
        foreach ($DB->get_records_sql($sql,['uid'=>$userid]) as $row) {
            ledger::post($userid,10,'Completed learning activity','completion:'.$row->coursemoduleid);
        }
        // Snapshot historic per-course balances exactly once. Earlier theme balances
        // clamped each course to zero, so historic debt must not consume another course's Sparks.
        if (!get_user_preferences('local_tlsparks_migrated',0,$userid)) {
            $spent=[];
            foreach($DB->get_records('user_preferences',['userid'=>$userid],'id','id,name,value') as $row){
                if(preg_match('/^tlprize_(\d+)_\d+$/D',$row->name,$m)){
                    $holding=json_decode($row->value,true);if(!is_array($holding))throw new \invalid_parameter_exception('Historic inventory needs administrator review');$spent[(int)$m[1]]=($spent[(int)$m[1]]??0)+max(0,(int)($holding['spent']??0));
                }else if(preg_match('/^theme_truelearners_stamps_(\d+)$/D',$row->name,$m)){
                    $legacy=json_decode($row->value,true);if(!is_array($legacy))throw new \invalid_parameter_exception('Historic stamp spending needs administrator review');$spent[(int)$m[1]]=($spent[(int)$m[1]]??0)+max(0,array_sum($legacy));
                }
            }
            foreach($spent as $courseid=>$total){
                $earned=10*(int)$DB->get_field_sql("SELECT COUNT(c.id) FROM {course_modules_completion} c JOIN {course_modules} cm ON cm.id=c.coursemoduleid WHERE c.userid=:uid AND cm.course=:course AND c.completionstate IN (1,2) AND cm.deletioninprogress=0",['uid'=>$userid,'course'=>$courseid]);
                $adjustment=min($earned,$total);
                if($adjustment>0)ledger::post($userid,-$adjustment,'Historic shop balance adjustment · course '.$courseid,'migration:course:'.$courseid);
            }
            set_user_preference('local_tlsparks_migrated',1,$userid);
        }
        $user=$DB->get_record('user',['id'=>$userid],'id,firstaccess',MUST_EXIST);
        if (!$user->firstaccess) return;
        $start=(new \DateTimeImmutable('@'.$user->firstaccess))->setTimezone(new \DateTimeZone('UTC'));
        $now=new \DateTimeImmutable('now',new \DateTimeZone('UTC'));
        if($start>$now)return;
        $years=$start->diff($now)->y;
        for($year=1;$year<=$years;$year++) {
            ledger::post($userid,100,'Learning anniversary · year '.$year,'anniversary:'.$year);
        }
    }
}
