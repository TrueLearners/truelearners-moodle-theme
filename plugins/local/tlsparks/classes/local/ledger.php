<?php
// SPDX-License-Identifier: GPL-3.0-or-later
namespace local_tlsparks\local;
defined('MOODLE_INTERNAL') || die();
final class ledger {
 public static function balance(int $userid):int {global $DB;return(int)$DB->get_field_sql('SELECT COALESCE(SUM(amount),0) FROM {local_tlsparks_ledger} WHERE userid=:id',['id'=>$userid]);}
 /** Internal callers must validate session, capability and reward eligibility first. */
 public static function post(int $userid,int $amount,string $reason,string $receipt,?callable $after=null):object {
  return self::batch([['userid'=>$userid,'amount'=>$amount,'reason'=>$reason,'receipt'=>$receipt]],$after)[0];
 }
 /** Locks are acquired in a stable order and held until all ledger and related changes commit. */
 public static function batch(array $operations,?callable $after=null):array {
  global $DB;
  if(method_exists($DB,'is_transaction_started')&&$DB->is_transaction_started())throw new \coding_exception('Sparks must own its transaction');
  $ids=[];
  foreach($operations as $op){if(($op['userid']??0)<1||!is_int($op['amount']??null)||$op['amount']===0||abs($op['amount'])>1000000||empty($op['reason'])||\core_text::strlen($op['reason'])>255||empty($op['receipt']))throw new \invalid_parameter_exception('Invalid Sparks transaction');$ids[(int)$op['userid']]=true;}
  if(!$ids)throw new \invalid_parameter_exception('No transactions');
  ksort($ids,SORT_NUMERIC);$locks=[];
  try{
   foreach(array_keys($ids) as $id){$lock=\core\lock\lock_config::get_lock_factory('local_tlsparks')->get_lock('account_'.$id,10);if(!$lock)throw new \moodle_exception('locktimeout');$locks[]=$lock;}
   $tx=$DB->start_delegated_transaction();$entries=[];$fresh=false;
   foreach($operations as $op){
    $userid=(int)$op['userid'];$amount=$op['amount'];$hash=hash('sha256',$userid."\0".$op['receipt']);
    $old=$DB->get_record('local_tlsparks_ledger',['receipt'=>$hash]);
    if($old){if((int)$old->amount!==$amount||$old->reason!==$op['reason'])throw new \invalid_parameter_exception('Receipt already used');$entries[]=$old;continue;}
    $user=$DB->get_record('user',['id'=>$userid,'deleted'=>0,'suspended'=>0],'id',MUST_EXIST);
    if(isguestuser($user))throw new \invalid_parameter_exception('Guest account');
    if($amount<0&&self::balance($userid)+$amount<0)throw new \invalid_parameter_exception('Insufficient Sparks');
    $entry=(object)['userid'=>$userid,'amount'=>$amount,'reason'=>$op['reason'],'receipt'=>$hash,'timecreated'=>time()];
    $entry->id=$DB->insert_record('local_tlsparks_ledger',$entry);$entries[]=$entry;$fresh=true;
   }
   if($fresh&&$after)$after();$tx->allow_commit();return $entries;
  }finally{foreach(array_reverse($locks) as $lock)$lock->release();}
 }
}
