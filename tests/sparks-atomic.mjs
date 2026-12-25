import fs from 'node:fs';import assert from 'node:assert/strict';import {PHP} from '@php-wasm/universal';import {loadNodeRuntime} from '@php-wasm/node';
const php=new PHP(await loadNodeRuntime('8.3',{emscriptenOptions:{processId:6}}));php.writeFile('/ledger.php',fs.readFileSync('plugins/local/tlsparks/classes/local/ledger.php'));
const r=await php.run({code:String.raw`<?php
namespace core\lock {class lock_config {static function get_lock_factory($n){return new self;}function get_lock($key,$t){$GLOBALS['locks'][]=$key;return new class{function release(){}};}}}
namespace {define('MOODLE_INTERNAL',true);define('MUST_EXIST',1);class invalid_parameter_exception extends \Exception{}class moodle_exception extends \Exception{}class coding_exception extends \Exception{}class core_text{static function strlen($s){return mb_strlen($s);}}function isguestuser($u){return false;}
$DB=new class {
 public $db;function __construct(){$this->db=new PDO('sqlite::memory:');$this->db->setAttribute(PDO::ATTR_ERRMODE,PDO::ERRMODE_EXCEPTION);$this->db->exec('CREATE TABLE local_tlsparks_ledger (id INTEGER PRIMARY KEY AUTOINCREMENT,userid INTEGER,amount INTEGER,reason TEXT,receipt TEXT UNIQUE,timecreated INTEGER)');$this->db->exec('CREATE TABLE inventory(userid INTEGER,qty INTEGER)');$this->db->exec('INSERT INTO inventory VALUES (5,0)');}
 function is_transaction_started(){return $this->db->inTransaction();}
 function start_delegated_transaction(){$this->db->beginTransaction();return new class($this->db){private $active=true;function __construct(private $db){}function allow_commit(){$this->db->commit();$this->active=false;}function __destruct(){if($this->active&&$this->db->inTransaction())$this->db->rollBack();}};}
 function get_field_sql($sql,$params){$s=$this->db->prepare(str_replace(['{','}'],'',$sql));$s->execute($params);return $s->fetchColumn();}
 function get_record($table,$where,...$rest){if($table==='user')return(object)['id'=>$where['id']];$s=$this->db->prepare('SELECT * FROM '.$table.' WHERE receipt=:receipt');$s->execute($where);return $s->fetchObject();}
 function insert_record($table,$record){$row=(array)$record;$sql='INSERT INTO '.$table.'('.implode(',',array_keys($row)).')VALUES(:'.implode(',:',array_keys($row)).')';$this->db->prepare($sql)->execute($row);return (int)$this->db->lastInsertId();}
};require '/ledger.php';use local_tlsparks\local\ledger;
ledger::post(5,50,'Welcome','welcome');
ledger::post(5,-20,'Purchase','purchase:1',function()use($DB){$DB->db->exec('UPDATE inventory SET qty=qty+1');});
ledger::post(5,-20,'Purchase','purchase:1',function()use($DB){$DB->db->exec('UPDATE inventory SET qty=qty+1');});
if(ledger::balance(5)!==30||(int)$DB->db->query('SELECT qty FROM inventory')->fetchColumn()!==1)throw new Exception('Replay duplicated purchase');
try{ledger::post(5,-10,'Purchase','purchase:2',function()use($DB){$DB->db->exec('UPDATE inventory SET qty=qty+1');throw new Exception('Inventory failed');});}catch(Exception $ok){}
if(ledger::balance(5)!==30||(int)$DB->db->query('SELECT qty FROM inventory')->fetchColumn()!==1)throw new Exception('Failed inventory did not roll back');
$GLOBALS['locks']=[];
try{ledger::batch([['userid'=>8,'amount'=>100,'reason'=>'Referral','receipt'=>'referral:8'],['userid'=>5,'amount'=>-100,'reason'=>'Invalid debit','receipt'=>'bad']]);}catch(invalid_parameter_exception $ok){}
if(ledger::balance(8)!==0||ledger::balance(5)!==30)throw new Exception('Partial referral committed');
if($GLOBALS['locks']!==['account_5','account_8'])throw new Exception('Unstable lock order');
echo 'PASS real SQLite transactions: purchase/inventory atomicity, rollback, replay idempotency, paired-award rollback and stable lock order';}
`});assert.equal(r.errors,'');assert.equal(r.exitCode,0,r.text);console.log(r.text);php.exit();
