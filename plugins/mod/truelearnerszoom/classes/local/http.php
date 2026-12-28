<?php
namespace mod_truelearnerszoom\local;
defined('MOODLE_INTERNAL') || die();
final class http {
 public static function request(string $url,array $headers=[],?string $body=null):array {
  $p=parse_url($url);if(($p['scheme']??'')!=='https'||empty($p['host'])||isset($p['user'])||isset($p['pass'])||(!empty($p['port'])&&$p['port']!==443))throw new \invalid_parameter_exception('HTTPS endpoint required');
  $addresses=gethostbynamel($p['host']);if(!$addresses)throw new \moodle_exception('cannotconnect');foreach($addresses as $ip)if(!filter_var($ip,FILTER_VALIDATE_IP,FILTER_FLAG_NO_PRIV_RANGE|FILTER_FLAG_NO_RES_RANGE))throw new \invalid_parameter_exception('Public endpoint required');
  $c=curl_init($url);try{curl_setopt_array($c,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_PROXY=>'',CURLOPT_IPRESOLVE=>CURL_IPRESOLVE_V4,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_CONNECTTIMEOUT=>5,CURLOPT_TIMEOUT=>12,CURLOPT_PROTOCOLS=>CURLPROTO_HTTPS,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_RESOLVE=>[$p['host'].':443:'.$addresses[0]],CURLOPT_HTTPHEADER=>array_merge(['Accept: application/json','User-Agent: TrueLearners-LiveClass'],$headers)]);if($body!==null)curl_setopt_array($c,[CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>$body]);$raw=curl_exec($c);if(!is_string($raw))throw new \moodle_exception('cannotconnect');return ['status'=>(int)curl_getinfo($c,CURLINFO_RESPONSE_CODE),'data'=>json_decode($raw,true)];}finally{curl_close($c);}
 }
}
