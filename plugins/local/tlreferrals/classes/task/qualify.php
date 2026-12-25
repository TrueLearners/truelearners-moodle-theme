<?php
namespace local_tlreferrals\task;
defined('MOODLE_INTERNAL') || die();
final class qualify extends \core\task\scheduled_task {
 public function get_name(){return 'Qualify referral enrollment rewards';}
 public function execute(){global $DB;
  $rows=$DB->get_recordset_sql("SELECT p.id,p.userid FROM {user_preferences} p WHERE p.name=:inviter AND NOT EXISTS (SELECT 1 FROM {user_preferences} done WHERE done.userid=p.userid AND done.name=:rewarded)",['inviter'=>'local_tlreferrals_inviter','rewarded'=>'local_tlreferrals_rewarded']);
  try{foreach($rows as $row)\local_tlreferrals\local\referrals::qualify((int)$row->userid);}finally{$rows->close();}
 }
}
