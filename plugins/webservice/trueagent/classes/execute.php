<?php
namespace webservice_trueagent;
defined('MOODLE_INTERNAL') || die();
final class execute extends \core_external\external_api {
 public static function execute_parameters(){
  return new \core_external\external_function_parameters([
   'functionname'=>new \core_external\external_value(PARAM_ALPHANUMEXT,'Registered Moodle external function'),
   'arguments'=>new \core_external\external_value(PARAM_RAW,'JSON object with function parameters')]);
 }
 public static function execute($functionname,$arguments){
  global $DB;
  $args=self::validate_parameters(self::execute_parameters(),compact('functionname','arguments'));
  require_capability('webservice/trueagent:use',\context_system::instance());
  if($args['functionname']==='webservice_trueagent_execute')throw new \invalid_parameter_exception('Recursive call');
  $input=json_decode($args['arguments']);
  if(!$input instanceof \stdClass || !$DB->record_exists('external_functions',['name'=>$args['functionname']]))
   throw new \invalid_parameter_exception('Unknown function or arguments');
  $result=self::call_external_function($args['functionname'],json_decode($args['arguments'],true));
  if($result['error'])throw new \moodle_exception('error','webservice_trueagent');
  return json_encode($result['data'],JSON_THROW_ON_ERROR|JSON_INVALID_UTF8_SUBSTITUTE);
 }
 public static function execute_returns(){return new \core_external\external_value(PARAM_RAW,'JSON result');}
}
