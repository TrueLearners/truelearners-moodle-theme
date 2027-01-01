<?php
namespace mod_truelearnerszoom\local;
defined('MOODLE_INTERNAL') || die();
final class zoom {
 public static function api(string $path):array {
  if(!preg_match('~^/(?:meetings/[0-9]{9,11}|users/[A-Za-z0-9_-]+/token\?type=zak)$~D',$path))throw new \invalid_parameter_exception('Invalid Zoom API path');
  $config=get_config('mod_truelearnerszoom');foreach(['accountid','clientid','clientsecret'] as $k)if(empty($config->$k))throw new \moodle_exception('notconfigured','truelearnerszoom');
  $r=http::request('https://zoom.us/oauth/token',['Authorization: Basic '.base64_encode($config->clientid.':'.$config->clientsecret),'Content-Type: application/x-www-form-urlencoded'],http_build_query(['grant_type'=>'account_credentials','account_id'=>$config->accountid],'','&',PHP_QUERY_RFC3986));if($r['status']!==200||empty($r['data']['access_token']))throw new \moodle_exception('notconfigured','truelearnerszoom');
  $r=http::request('https://api.zoom.us/v2'.$path,['Authorization: Bearer '.$r['data']['access_token']]);if($r['status']!==200||!is_array($r['data']))throw new \moodle_exception('cannotconnect');return $r['data'];
 }
 public static function sdk(array $parsed,int $role):array {
  $id=(string)get_config('mod_truelearnerszoom','sdkid');$secret=(string)get_config('mod_truelearnerszoom','sdksecret');if($id===''||$secret==='')throw new \moodle_exception('notconfigured','truelearnerszoom');meeting::jwt();$iat=time()-30;$payload=['appKey'=>$id,'mn'=>$parsed['number'],'role'=>$role,'iat'=>$iat,'exp'=>$iat+3600,'tokenExp'=>$iat+3600];$m=self::api('/meetings/'.$parsed['number']);$out=['signature'=>\Firebase\JWT\JWT::encode($payload,$secret,'HS256'),'meetingNumber'=>$parsed['number'],'password'=>(string)($m['password']??'')];
  if($role===1){if(empty($m['host_id'])||!preg_match('/^[A-Za-z0-9_-]+$/D',$m['host_id']))throw new \moodle_exception('cannotconnect');$token=self::api('/users/'.$m['host_id'].'/token?type=zak');if(empty($token['token']))throw new \moodle_exception('cannotconnect');$out['zak']=$token['token'];}return $out;
 }
 public static function start(string $number):string {$m=self::api('/meetings/'.$number);$url=(string)($m['start_url']??'');$p=parse_url($url);if(($p['scheme']??'')!=='https'||!preg_match('/(^|\.)zoom\.us$/i',$p['host']??'')||isset($p['user'])||isset($p['pass']))throw new \moodle_exception('cannotconnect');return $url;}
}
