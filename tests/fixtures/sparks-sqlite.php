<?php
namespace core\lock {class lock_config{static function get_lock_factory($n){return new self;}function get_lock($key,$timeout){return new class{function release(){}};}}}
namespace core\event {class user_created{function __construct(public $objectid){}}}
namespace {
define('MOODLE_INTERNAL',true);define('MUST_EXIST',1);
class invalid_parameter_exception extends \Exception{}class moodle_exception extends \Exception{}class coding_exception extends \Exception{}class core_text{static function strlen($s){return mb_strlen($s);}}
$USER=(object)['id'=>0];$SESSION=(object)[];$config=[];
function isloggedin(){return $GLOBALS['USER']->id>0;}
function isguestuser($u=null){return ($u??$GLOBALS['USER'])->id===0;}
function is_siteadmin($u){return (is_object($u)?$u->id:$u)===1;}
function get_config($p,$key){return $GLOBALS['config'][$p][$key]??false;}
function get_user_preferences($name,$default=0,$userid=0){global $DB,$USER;$r=$DB->get_record('user_preferences',['userid'=>$userid?:$USER->id,'name'=>$name]);return $r?$r->value:$default;}
function set_user_preference($name,$value,$userid=0){global $DB,$USER;$DB->db->prepare('INSERT INTO user_preferences(userid,name,value)VALUES(?,?,?) ON CONFLICT(userid,name) DO UPDATE SET value=excluded.value')->execute([$userid?:$USER->id,$name,$value]);}
$DB=new class{
 public $db;
 function __construct(){
  $this->db=new PDO('sqlite::memory:');$this->db->setAttribute(PDO::ATTR_ERRMODE,PDO::ERRMODE_EXCEPTION);
  foreach([
   'CREATE TABLE local_tlsparks_ledger(id INTEGER PRIMARY KEY AUTOINCREMENT,userid INTEGER,amount INTEGER,reason TEXT,receipt TEXT UNIQUE,timecreated INTEGER)',
   'CREATE TABLE user(id INTEGER PRIMARY KEY,email TEXT,deleted INTEGER DEFAULT 0,suspended INTEGER DEFAULT 0,confirmed INTEGER DEFAULT 1,firstaccess INTEGER DEFAULT 0)',
   'CREATE TABLE user_preferences(id INTEGER PRIMARY KEY AUTOINCREMENT,userid INTEGER,name TEXT,value TEXT,UNIQUE(userid,name))',
   'CREATE TABLE role(id INTEGER PRIMARY KEY,archetype TEXT)',
   'CREATE TABLE role_assignments(id INTEGER PRIMARY KEY,userid INTEGER,roleid INTEGER)',
   'CREATE TABLE course(id INTEGER PRIMARY KEY,visible INTEGER)',
   'CREATE TABLE enrol(id INTEGER PRIMARY KEY,courseid INTEGER,status INTEGER)',
   'CREATE TABLE user_enrolments(id INTEGER PRIMARY KEY,userid INTEGER,enrolid INTEGER,status INTEGER,timestart INTEGER,timeend INTEGER)',
   'CREATE TABLE course_modules(id INTEGER PRIMARY KEY,course INTEGER,deletioninprogress INTEGER DEFAULT 0)',
   'CREATE TABLE course_modules_completion(id INTEGER PRIMARY KEY,userid INTEGER,coursemoduleid INTEGER,completionstate INTEGER)'
  ] as $sql)$this->db->exec($sql);
 }
 function sql($sql,$params=[]){$s=$this->db->prepare(str_replace(['{','}'],'',$sql));$s->execute($params);return $s;}
 function is_transaction_started(){return $this->db->inTransaction();}
 function start_delegated_transaction(){$this->db->beginTransaction();return new class($this->db){private $active=true;function __construct(private $db){}function allow_commit(){$this->db->commit();$this->active=false;}function __destruct(){if($this->active&&$this->db->inTransaction())$this->db->rollBack();}};}
 function get_field_sql($sql,$params){return $this->sql($sql,$params)->fetchColumn();}
 function record_exists_sql($sql,$params){return $this->sql($sql,$params)->fetchColumn()!==false;}
 function record_exists($table,$where){return (bool)$this->get_record($table,$where);}
 function get_record($table,$where,...$args){$conditions=[];foreach($where as $k=>$v)$conditions[]=$k.'=:'.$k;return $this->sql('SELECT * FROM '.$table.' WHERE '.implode(' AND ',$conditions),$where)->fetchObject();}
 function get_records_sql($sql,$params){$out=[];foreach($this->sql($sql,$params)->fetchAll(PDO::FETCH_OBJ) as $r){$values=(array)$r;$out[reset($values)]=$r;}return $out;}
 function get_records($table,$where=[],$order='',...$args){$c=[];foreach($where as $k=>$v)$c[]=$k.'=:'.$k;return $this->get_records_sql('SELECT * FROM '.$table.($c?' WHERE '.implode(' AND ',$c):'').($order?' ORDER BY '.$order:''),$where);}
 function insert_record($table,$r){$row=(array)$r;$this->sql('INSERT INTO '.$table.'('.implode(',',array_keys($row)).')VALUES(:'.implode(',:',array_keys($row)).')',$row);return(int)$this->db->lastInsertId();}
};
}
