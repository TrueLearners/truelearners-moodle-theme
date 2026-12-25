import fs from 'node:fs';
import assert from 'node:assert/strict';
import {PHP} from '@php-wasm/universal';
import {loadNodeRuntime} from '@php-wasm/node';
const php=new PHP(await loadNodeRuntime('8.3',{emscriptenOptions:{processId:2}}));
php.writeFile('/ledger.php',fs.readFileSync('plugins/local/tlsparks/classes/local/ledger.php'));
const result=await php.run({code:String.raw`<?php
namespace core\lock {class lock_config {static function get_lock_factory($n){return new self;}function get_lock($a,$b){return new class{function release(){}};}}}
namespace {
define('MOODLE_INTERNAL',1);define('MUST_EXIST',1);
class invalid_parameter_exception extends \Exception{}class moodle_exception extends \Exception{}
class core_text {static function strlen($s){return strlen($s);}}
function isguestuser($u){return false;}
$DB=new class {
 public $rows=[];
 function get_field_sql($sql,$params){return array_sum(array_map(fn($r)=>$r->userid===$params['id']?$r->amount:0,$this->rows));}
 function get_record($table,$where,...$args){if($table==='user')return(object)['id'=>$where['id']];foreach($this->rows as $r)if($r->receipt===$where['receipt'])return $r;return false;}
 function start_delegated_transaction(){return new class{function allow_commit(){}};}
 function insert_record($t,$r){$r->id=count($this->rows)+1;$this->rows[]=$r;return $r->id;}
};
require '/ledger.php';
use local_tlsparks\local\ledger;
ledger::post(5,50,'Welcome','welcome');
ledger::post(5,50,'Welcome','welcome');
ledger::post(5,-30,'Shop purchase','purchase:1');
if(ledger::balance(5)!==20||ledger::balance(6)!==0)throw new \Exception('Balance mismatch');
try{ledger::post(5,-30,'Shop purchase','purchase:2');throw new \Exception('Overspent');}catch(invalid_parameter_exception $ok){}
try{ledger::post(5,500,'Changed','welcome');throw new \Exception('Changed receipt');}catch(invalid_parameter_exception $ok){}
echo 'PASS ledger duplicate award, account isolation, overspending and receipt conflict';
}`});
assert.equal(result.errors,'');assert.equal(result.exitCode,0,result.text);console.log(result.text);php.exit();
