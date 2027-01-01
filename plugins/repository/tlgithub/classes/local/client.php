<?php
// SPDX-License-Identifier: GPL-3.0-or-later
namespace repository_tlgithub\local;
defined('MOODLE_INTERNAL') || die();
final class client {
    public static function id(): string {return trim((string)get_config('tlgithub','clientid'));}
    public static function valid_repo(string $repo): bool {return (bool)preg_match('~^[A-Za-z0-9][A-Za-z0-9_.-]{0,99}/[A-Za-z0-9][A-Za-z0-9_.-]{0,99}$~D',$repo);}
    public static function connected(): bool {return get_user_preferences('repository_tlgithub_token','')!=='';}
    public static function disconnect(): void {unset_user_preference('repository_tlgithub_token');}
    public static function save(array $data): void {
        $value=['client'=>self::id(),'access'=>$data['access_token'],'refresh'=>$data['refresh_token']??'','expires'=>isset($data['expires_in'])?time()+(int)$data['expires_in']:0];
        set_user_preference('repository_tlgithub_token',\core\encryption::encrypt(json_encode($value)));
    }
    public static function token(): string {
        global $USER;
        $lock=\core\lock\lock_config::get_lock_factory('repository_tlgithub')->get_lock('token_'.$USER->id,5);
        if(!$lock)throw new \repository_exception('apifailed','repository_tlgithub');
        try{
            $data=json_decode(\core\encryption::decrypt((string)get_user_preferences('repository_tlgithub_token','')),true);
            if(empty($data['access'])||($data['client']??'')!==self::id())throw new \repository_exception('apifailed','repository_tlgithub');
            if(!empty($data['expires'])&&$data['expires']<=time()+60){
                if(empty($data['refresh'])){self::disconnect();throw new \repository_exception('apifailed','repository_tlgithub');}
                $new=self::oauth('https://github.com/login/oauth/access_token',['client_id'=>self::id(),'grant_type'=>'refresh_token','refresh_token'=>$data['refresh']]);
                if(empty($new['access_token'])){self::disconnect();throw new \repository_exception('apifailed','repository_tlgithub');}
                self::save($new);return $new['access_token'];
            }
            return $data['access'];
        }finally{$lock->release();}
    }
    public static function oauth(string $url,array $args): array {
        if(!in_array($url,['https://github.com/login/device/code','https://github.com/login/oauth/access_token'],true))throw new \invalid_parameter_exception('Invalid OAuth endpoint');
        $c=curl_init($url);try{curl_setopt_array($c,[CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>http_build_query($args,'','&',PHP_QUERY_RFC3986),CURLOPT_HTTPHEADER=>['Accept: application/json','Content-Type: application/x-www-form-urlencoded','User-Agent: TrueLearners-Moodle'],CURLOPT_RETURNTRANSFER=>true,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_CONNECTTIMEOUT=>10,CURLOPT_TIMEOUT=>25,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_PROTOCOLS=>CURLPROTO_HTTPS]);$raw=curl_exec($c);$status=(int)curl_getinfo($c,CURLINFO_HTTP_CODE);$data=is_string($raw)?json_decode($raw,true):null;if($status!==200||!is_array($data))throw new \repository_exception('apifailed','repository_tlgithub');return $data;}finally{curl_close($c);}
    }
    public static function api(string $path): array {
        if(!preg_match('~^/(?:user/repos\?per_page=30&sort=updated&page=\d+|repos/[A-Za-z0-9_.-]+/[A-Za-z0-9_.-]+/releases(?:\?per_page=30&page=\d+|/assets/\d+))$~D',$path))throw new \invalid_parameter_exception('Invalid GitHub API path');
        $c=curl_init('https://api.github.com'.$path);try{curl_setopt_array($c,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_HTTPHEADER=>['Accept: application/vnd.github+json','Authorization: Bearer '.self::token(),'User-Agent: TrueLearners-Moodle','X-GitHub-Api-Version: 2022-11-28'],CURLOPT_FOLLOWLOCATION=>false,CURLOPT_TIMEOUT=>25,CURLOPT_CONNECTTIMEOUT=>10,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_PROTOCOLS=>CURLPROTO_HTTPS]);$raw=curl_exec($c);$status=(int)curl_getinfo($c,CURLINFO_HTTP_CODE);if($status===401)self::disconnect();$data=is_string($raw)?json_decode($raw,true):null;if($status!==200||!is_array($data))throw new \repository_exception('apifailed','repository_tlgithub');return $data;}finally{curl_close($c);}
    }
    public static function asset_endpoint(string $url): array {
        $p=parse_url($url);$host=strtolower($p['host']??'');
        if(($p['scheme']??'')!=='https'||!in_array($host,['release-assets.githubusercontent.com','objects.githubusercontent.com'],true)||isset($p['user'])||isset($p['pass'])||isset($p['fragment'])||(isset($p['port'])&&$p['port']!==443)||preg_match('/[\x00-\x20\x7f\\\\]/',$url))throw new \invalid_parameter_exception('Invalid GitHub download redirect');
        $ips=gethostbynamel($host);if(!$ips)throw new \invalid_parameter_exception('Cannot resolve asset host');
        foreach($ips as $ip)if(!filter_var($ip,FILTER_VALIDATE_IP,FILTER_FLAG_IPV4|FILTER_FLAG_NO_PRIV_RANGE|FILTER_FLAG_NO_RES_RANGE))throw new \invalid_parameter_exception('Private asset host');
        return [$host,$ips[0]];
    }
    public static function stream(string $url,string $target,?string $token=null,?array $pin=null): array {
        $file=fopen($target,'wb');if(!$file)throw new \repository_exception('downloadfailed','repository_tlgithub');$written=0;$location='';$c=curl_init($url);
        try{
            $headers=['Accept: application/octet-stream','User-Agent: TrueLearners-Moodle'];if($token!==null)$headers[]='Authorization: Bearer '.$token;
            $opts=[CURLOPT_HTTPHEADER=>$headers,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_TIMEOUT=>90,CURLOPT_CONNECTTIMEOUT=>10,CURLOPT_PROTOCOLS=>CURLPROTO_HTTPS,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,
                CURLOPT_HEADERFUNCTION=>static function($c,$h)use(&$location){if(stripos($h,'Location:')===0)$location=trim(substr($h,9));return strlen($h);},
                CURLOPT_WRITEFUNCTION=>static function($c,$bytes)use($file,&$written){if($written+strlen($bytes)>52428800)return 0;$n=fwrite($file,$bytes);$written+=$n?:0;return $n?:0;}];
            if($pin){$opts[CURLOPT_RESOLVE]=[$pin[0].':443:'.$pin[1]];$opts[CURLOPT_IPRESOLVE]=CURL_IPRESOLVE_V4;$opts[CURLOPT_PROXY]='';}
            curl_setopt_array($c,$opts);$ok=curl_exec($c);return [$ok!==false,(int)curl_getinfo($c,CURLINFO_HTTP_CODE),$written,$location];
        }finally{fclose($file);curl_close($c);}
    }
    public static function download(string $repo,int $id,string $target,int $expected,string $digest=''): void {
        if(!self::valid_repo($repo)||$id<1||$expected<1||$expected>52428800)throw new \invalid_parameter_exception('Invalid asset');
        try{
            [$ok,$status,$bytes,$redirect]=self::stream('https://api.github.com/repos/'.$repo.'/releases/assets/'.$id,$target,self::token());
            if(in_array($status,[301,302,303,307,308],true)){
                $pin=self::asset_endpoint($redirect);[$ok,$status,$bytes]=self::stream($redirect,$target,null,$pin);
            }
            if(!$ok||$status!==200||$bytes!==$expected)throw new \repository_exception('downloadfailed','repository_tlgithub');
            if(preg_match('/^sha256:([a-f0-9]{64})$/D',$digest,$m)&&!hash_equals($m[1],hash_file('sha256',$target)))throw new \repository_exception('downloadfailed','repository_tlgithub');
            $zip=new \ZipArchive;if($zip->open($target)!==true)throw new \repository_exception('downloadfailed','repository_tlgithub');$zip->close();
        }catch(\Throwable $error){if(is_file($target))unlink($target);throw $error;}
    }
}
