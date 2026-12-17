<?php
namespace core_external {
abstract class external_description {
    public $desc = '';
    public $required = VALUE_REQUIRED;
    public $allownull = false;
}
class external_single_structure extends external_description {
    public function __construct(public $keys) {}
}
class external_multiple_structure extends external_description {
    public function __construct(public $content) {}
}
class external_value extends external_description {
    public function __construct(public $type) {}
}
class external_api {
    public static function external_function_info($name) {
        return (object)['name'=>$name,'description'=>'Mock Moodle function',
            'parameters_desc'=>new external_single_structure(['courses'=>new external_multiple_structure(
                new external_single_structure(['categoryid'=>new external_value(PARAM_INT),'fullname'=>new external_value(PARAM_TEXT)]))]),
            'returns_desc'=>new external_value(PARAM_TEXT)];
    }
    public static function clean_returnvalue($schema,$value) {return $value;}
}
}
namespace core\event {
class webservice_function_called {
    public static function create($data){return new self;}
    public function trigger(){}
}
}
namespace {
define('MOODLE_INTERNAL',true); define('WEBSERVICE_AUTHMETHOD_PERMANENT_TOKEN', 1);
define('VALUE_REQUIRED', 1); define('PARAM_INT','int'); define('PARAM_FLOAT','float'); define('PARAM_TEXT','text'); define('PARAM_BOOL','bool');
$CFG = (object)['enablewebservices'=>1,'wwwroot'=>'https://moodle.invalid','dirroot'=>'/www','webserviceprotocols'=>'trueagent'];
$USER = (object)['id'=>477];
$DB = new class {
    public function get_record($table,$where) {
        if ($table==='external_services') {
            return $where['id']===4 && $where['shortname']==='truelearners_mcp' ? (object)['id'=>4,'requiredcapability'=>'moodle/course:create'] : false;
        }
        switch ($_SERVER['HTTP_X_FIXTURE_MEMBER'] ?? '') {
            case 'no': return false;
            case 'expired': return (object)['validuntil'=>time()-5,'iprestriction'=>''];
            case 'ip': return (object)['validuntil'=>0,'iprestriction'=>'not allowed'];
        }
        return (object)['validuntil'=>time()+50,'iprestriction'=>''];
    }
    public function get_records($table,$filter,$order,$fields,$offset,$limit) {
        return $offset===0 ? [(object)['functionname'=>'core_course_create_courses']] : [];
    }
    public function record_exists($table,$where) {
        return $where['externalserviceid']===4 && $where['functionname']==='core_course_create_courses';
    }
    public function is_transaction_started() {return false;}
};
function moodle_needs_upgrading(){return !empty($_SERVER['HTTP_X_FIXTURE_UPGRADE']);}
function get_config($a,$b) {return $b==='enabled' && ($_SERVER['HTTP_X_FIXTURE_DISABLED'] ?? '0')!=='1';}
class moodle_url {function __construct(private $url,private $p=[]){}function out($e=true){return 'https://moodle.invalid'.$this->url.($this->p?'?'.http_build_query($this->p):'');}}
function getremoteaddr(){return '127.0.0.1';}
function address_in_subnet($a,$b){return false;}
function isguestuser(){return false;}
function has_capability($a,$b){return empty($_SERVER['HTTP_X_FIXTURE_CAPABILITY']);}
abstract class webservice_base_server {
    protected $token,$restricted_serviceid,$wsname,$function,$parameters,$returns,$functionname,$restricted_context;
    public function __construct($authmethod){}
    protected function authenticate_user() {
        if ($this->token==='FixtureOtherService') {$this->restricted_serviceid=9; return;}
        if ($this->token!=='FixtureValidToken99') {throw new Exception('token invalid');}
        $this->restricted_serviceid=4;
        $this->restricted_context='fixture';
    }
    protected function execute() {
        $course = $this->parameters['courses'][0];
        if (!is_int($course['categoryid'] ?? null)) {throw new Exception('category id required');}
        $this->returns = [['id'=>7,'shortname'=>'fixture','fullname'=>$course['fullname']]];
    }
}
require __DIR__.'/webservice/trueagent/classes/local/mcp_server.php';
require __DIR__.'/webservice/trueagent/classes/local/plugin_install.php';
function is_siteadmin($user=null){return !empty($_SERVER['HTTP_X_FIXTURE_ADMIN']);}
class_alias('FixtureOAuth','webservice_trueagent\\local\\oauth');
class FixtureOAuth {static function access_allowed($token){return true;}static function issuer(){return 'https://moodle.invalid/webservice/trueagent';}static function challenge(){return 'Bearer resource_metadata="https://moodle.invalid/webservice/trueagent/metadata.php?resource=1"';}}
}
