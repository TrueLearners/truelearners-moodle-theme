<?php
namespace core\session {class manager {static function set_user($u){$GLOBALS['USER']=$u;}}}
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
class external_api {static function set_context_restriction($c){}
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
    public function get_field($table,$field,$where){return file_get_contents('/keys');}
    public function get_record($table,$where) {
        if ($table==='trueagent_clerk_links') return $where['identityhash']===hash('sha256',"https://issuer.invalid\0user_verified")?(object)['userid'=>52,'active'=>1]:false;
        if ($table==='user') return (object)['id'=>$where['id'],'auth'=>'manual'];
        if ($table==='external_services') {
            return ($where['id']??4)===4 && $where['shortname']==='truelearners_mcp' ? (object)['id'=>4,'requiredcapability'=>'moodle/course:create'] : false;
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
function optional_param($k,$d,$t){return $_GET[$k]??$d;}
function get_auth_plugin($a){return (object)['config'=>(object)[]];}
function is_enabled_auth($a){return true;}
function enrol_check_plugins($u,$v){}
function set_login_session_preferences(){}
class context_system{static function instance(){return new self;}}
function get_config($a,$b) {
 if(file_exists('/keys')) {
    $config=['clerk_oauth'=>1,'clerk_enabled'=>1,'clerk_key'=>'pk_test_fixture','clerk_issuer'=>'https://issuer.invalid'];
    if(isset($config[$b]))return $config[$b];
 }
 return $b==='enabled' && ($_SERVER['HTTP_X_FIXTURE_DISABLED'] ?? '0')!=='1';}
class moodle_url {function __construct(private $url,private $p=[]){}function out($e=true){return 'https://moodle.invalid'.$this->url.($this->p?'?'.http_build_query($this->p):'');}}
function getremoteaddr(){return '127.0.0.1';}
function address_in_subnet($a,$b){return false;}
function isguestuser(){return false;}
function has_capability($a,$b){return empty($_SERVER['HTTP_X_FIXTURE_CAPABILITY']);}
abstract class webservice_base_server {
    protected $userid,$token,$restricted_serviceid,$wsname,$function,$parameters,$returns,$functionname,$restricted_context;
    public function __construct($authmethod){}
    protected function authenticate_user() {
        if ($this->token==='FixtureOtherService') {$this->restricted_serviceid=9; return;}
        if ($this->token!=='FixtureValidToken99') {throw new Exception('token invalid');}
        $this->restricted_serviceid=4;
        $this->restricted_context='fixture';
    }
    protected function execute() {
        if(file_exists('/keys') && $GLOBALS['USER']->id!==52)throw new Exception('wrong user');
        $course = $this->parameters['courses'][0];
        if (!is_int($course['categoryid'] ?? null)) {throw new Exception('category id required');}
        $this->returns = [['id'=>7,'shortname'=>'fixture','fullname'=>$course['fullname']]];
    }
}
require __DIR__.'/webservice/trueagent/classes/local/mcp_server.php';
require __DIR__.'/webservice/trueagent/classes/local/plugin_install.php';
function is_siteadmin($user=null){return !empty($_SERVER['HTTP_X_FIXTURE_ADMIN']);}
require __DIR__.'/webservice/trueagent/classes/local/oauth.php';
require __DIR__.'/webservice/trueagent/classes/local/clerk_identity.php';
spl_autoload_register(function($class){if(str_starts_with($class,'Firebase\\JWT\\'))require '/www/jwt/'.substr($class,13).'.php';});
}
