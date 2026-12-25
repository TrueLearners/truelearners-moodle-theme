import fs from 'node:fs';import assert from 'node:assert/strict';
import {PHP} from '@php-wasm/universal';import {loadNodeRuntime} from '@php-wasm/node';
const php=new PHP(await loadNodeRuntime('8.3',{emscriptenOptions:{processId:4}}));
for(const name of ['birthdays','awards'])php.writeFile('/'+name+'.php',fs.readFileSync('plugins/local/tlsparks/classes/local/'+name+'.php'));
const r=await php.run({code:String.raw`<?php
namespace local_tlsparks\local {class ledger{public static $receipts=[];static function post($id,$amount,$reason,$receipt){self::$receipts[$id.':'.$receipt]=$amount;}}}
namespace {define('MOODLE_INTERNAL',true);define('MUST_EXIST',1);$prefs=[];
function get_user_preferences($key,$default='',$uid=0){return $GLOBALS['prefs'][$uid][$key]??$default;}
function set_user_preference($key,$value,$uid=0){$GLOBALS['prefs'][$uid][$key]=$value;}
function get_config($p,$k){return false;}
function is_siteadmin($id){return $id===1;}
$DB=new class{function record_exists_sql($sql,$args){return $args['uid']===5;}function get_records_sql($sql,$args){return [(object)['id'=>1,'coursemoduleid'=>11]];}function get_records(...$args){return [];}function get_record(...$args){return(object)['id'=>5,'firstaccess'=>strtotime('-2 years -1 day')];}};
require '/birthdays.php';require '/awards.php';
use local_tlsparks\local\birthdays;use local_tlsparks\local\awards;use local_tlsparks\local\ledger;
foreach([['2012-02-29','2025-02-28',true],['2012-02-29','2024-02-28',false],['2012-02-29','2024-02-29',true],['2012-07-10','2025-07-10',true],['','2025-07-10',false]] as [$dob,$day,$expected])if(birthdays::due($dob,$day)!==$expected)throw new Exception('Birthday date rule');
$prefs[5]['local_tlsparks_dob']='2012-'.gmdate('m-d');
if(!birthdays::claim(5)||!birthdays::claim(5)||birthdays::claim(1))throw new Exception('Birthday eligibility');
if(count(ledger::$receipts)!==1)throw new Exception('Birthday receipt not idempotent');
awards::synchronize(5);awards::synchronize(5);
if(count(array_filter(array_keys(ledger::$receipts),fn($s)=>str_contains($s,'anniversary:')))!==2)throw new Exception('Anniversary duplicated');
if((ledger::$receipts['5:completion:11']??0)!==10)throw new Exception('Completion award');
echo 'PASS birthday eligibility, leap-year rules, annual idempotency, completion receipts';}
`});assert.equal(r.errors,'');assert.equal(r.exitCode,0,r.text);console.log(r.text);php.exit();
