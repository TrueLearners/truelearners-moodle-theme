<?php
// SPDX-License-Identifier: GPL-3.0-or-later
namespace webservice_trueagent\local;
defined('MOODLE_INTERNAL') || die();

final class clerk_identity {
    public static function ready(): bool {
        return preg_match('~^https://[a-z0-9.-]+$~iD',self::issuer()) &&
            preg_match('/^pk_(live|test)_[A-Za-z0-9_=-]+$/D',(string)get_config('webservice_trueagent','clerk_key')) &&
            (bool)get_config('webservice_trueagent','clerk_enabled') &&
            (bool)get_config('webservice_trueagent','clerk_key') && self::issuer()!=='';
    }
    public static function issuer(): string {
        return rtrim(trim((string)get_config('webservice_trueagent','clerk_issuer')),'/');
    }
    public static function origin(): string {
        global $CFG;
        $p=parse_url($CFG->wwwroot);
        return $p['scheme'].'://'.$p['host'].(isset($p['port'])?':'.$p['port']:'');
    }
    private static function keys(string $kid): array {
        global $CFG;
        $issuer=self::issuer();$parts=parse_url($issuer);
        if (!$parts || ($parts['scheme']??'')!=='https' || isset($parts['user']) || isset($parts['pass']) ||
                !empty($parts['query']) || !empty($parts['fragment']) || !empty($parts['path'])) {
            throw new \invalid_parameter_exception('Clerk issuer must be an HTTPS origin.');
        }
        $name='clerk_jwks_'.hash('sha256',$issuer);
        $read=static function() use ($name) {
            global $DB;
            return json_decode((string)$DB->get_field('config_plugins','value',['plugin'=>'webservice_trueagent','name'=>$name]),true)?:[];
        };
        $cache=$read();
        $find=static function(array $c) use ($kid): bool {
            foreach ($c['keys']??[] as $key) if (($key['kid']??'')===$kid) return true;
            return false;
        };
        if (($cache['expires']??0)>time() && $find($cache)) return ['keys'=>$cache['keys']];
        $lock=\core\lock\lock_config::get_lock_factory('webservice_trueagent')->get_lock($name,3);
        if (!$lock) throw new \invalid_parameter_exception('Clerk signing keys are busy; retry.');
        try {
            $cache=$read();
            if (($cache['expires']??0)>time() && $find($cache)) return ['keys'=>$cache['keys']];
            if (($cache['checked']??0)>time()-5) throw new \invalid_parameter_exception('Unknown Clerk signing key; retry shortly.');
            set_config($name,json_encode(array_merge($cache,['checked'=>time()])),'webservice_trueagent');
            require_once($CFG->libdir.'/filelib.php');
            $curl=new \curl();
            $raw=$curl->get($issuer.'/.well-known/jwks.json',[],['CURLOPT_FOLLOWLOCATION'=>false,
                'CURLOPT_TIMEOUT'=>8,'CURLOPT_CONNECTTIMEOUT'=>4,'CURLOPT_MAXFILESIZE'=>65536]);
            $doc=is_string($raw)&&strlen($raw)<=65536?json_decode($raw,true):null;
            if (($curl->get_info()['http_code']??0)!==200 || !is_array($doc['keys']??null) || count($doc['keys'])>20) {
                throw new \invalid_parameter_exception('Clerk signing keys could not be retrieved.');
            }
            $keys=array_values(array_filter($doc['keys'],static fn($key)=>is_array($key) &&
                ($key['kty']??'')==='RSA' && ($key['alg']??'RS256')==='RS256' && ($key['use']??'sig')==='sig'));
            set_config($name,json_encode(['keys'=>$keys,'checked'=>time(),'expires'=>time()+300]),'webservice_trueagent');
            return ['keys'=>$keys];
        } finally {$lock->release();}
    }
    public static function verify(string $jwt): object {
        return self::signed($jwt, false);
    }
    public static function access(string $jwt): object {
        return self::signed($jwt, true);
    }
    private static function signed(string $jwt, bool $access): object {
        if (!self::ready() || strlen($jwt)>16384) throw new \invalid_parameter_exception('Clerk sign-in is not configured.');
        $parts=explode('.',$jwt);
        $header=count($parts)===3?json_decode(base64_decode(strtr($parts[0],'-_','+/')),true):null;
        if (!$header || ($header['alg']??'')!=='RS256' || !is_string($header['kid']??null) ||
                strlen($header['kid'])>200 || isset($header['crit'])) throw new \invalid_parameter_exception('Invalid Clerk token header.');
        $keys=\Firebase\JWT\JWK::parseKeySet(self::keys($header['kid']),'RS256');
        $leeway=\Firebase\JWT\JWT::$leeway;
        try {\Firebase\JWT\JWT::$leeway=5;$claims=\Firebase\JWT\JWT::decode($jwt,$keys);}
        finally {\Firebase\JWT\JWT::$leeway=$leeway;}
        if ($access) {
            $aud=$claims->aud??null;
            if (($header['typ']??'')!=='at+jwt' || isset($claims->sid) ||
                    ($claims->iss??null)!==self::issuer() || !is_string($claims->sub??null) ||
                    !preg_match('/^user_[a-zA-Z0-9]{1,240}$/D',$claims->sub) ||
                    !is_int($claims->exp??null) || $claims->exp<=time() ||
                    (isset($claims->iat) && (!is_int($claims->iat) || $claims->iat>time()+5 || $claims->iat>=$claims->exp)) ||
                    (isset($claims->nbf) && (!is_int($claims->nbf) || $claims->nbf>time())) ||
                    ($aud!==oauth::resource() && $aud!==[oauth::resource()])) {
                throw new \invalid_parameter_exception('Invalid Clerk OAuth access token');
            }
            return (object)['issuer'=>$claims->iss,'subject'=>$claims->sub];
        }
        if (($header['typ']??'')==='at+jwt') throw new \invalid_parameter_exception('Session token required');
        if (($claims->iss??'')!==self::issuer() || !is_string($claims->sub??null) || $claims->sub==='' || strlen($claims->sub)>255 ||
                !is_string($claims->sid??null) || $claims->sid==='' || strlen($claims->sid)>255 ||
                !is_int($claims->exp??null) || !is_int($claims->iat??null) || $claims->exp<=time() ||
                $claims->iat>time()+5 || $claims->iat>=$claims->exp || $claims->exp-$claims->iat>600 ||
                (isset($claims->nbf) && (!is_int($claims->nbf) || $claims->nbf>time()+5)) ||
                (isset($claims->sts) && $claims->sts!=='active')) throw new \invalid_parameter_exception('Invalid or expired Clerk identity claims.');
        $parties=array_filter(array_map('trim',preg_split('/\R/',(string)get_config('webservice_trueagent','clerk_parties'))));
        if (!$parties) $parties=[self::origin()];
        if (isset($claims->azp) && (!is_string($claims->azp) || !in_array($claims->azp,$parties,true))) {
            throw new \invalid_parameter_exception('Clerk authorized party does not match this site.');
        }
        return (object)['issuer'=>$claims->iss,'subject'=>$claims->sub,'session'=>$claims->sid];
    }
    public static function hash(string $issuer,string $subject): string {return hash('sha256',$issuer."\0".$subject);}
    public static function linked(string $issuer,string $subject): ?object {
        global $DB;
        return $DB->get_record('trueagent_clerk_links',['identityhash'=>self::hash($issuer,$subject)])?:null;
    }
    public static function grant_allowed(object $grant): bool {
        global $DB;
        if (empty($grant->clerklink)) return true;
        $link=$DB->get_record('trueagent_clerk_links',['id'=>$grant->clerklink,'userid'=>$grant->userid,'active'=>1]);
        return $link && hash_equals($link->generation,$grant->clerkversion??'');
    }
    public static function link(object $proof,int $userid): object {
        global $DB;
        $lock=\core\lock\lock_config::get_lock_factory('webservice_trueagent')->get_lock('clerk_linking',3);
        if (!$lock) throw new \invalid_parameter_exception('Linking busy; retry.');
        try {
            $transaction=$DB->start_delegated_transaction();
            $identity=self::hash($proof->issuer,$proof->subject);
            $byidentity=$DB->get_record('trueagent_clerk_links',['identityhash'=>$identity]);
            $byuser=$DB->get_record('trueagent_clerk_links',['userid'=>$userid]);
            if (($byidentity && (int)$byidentity->userid!==$userid) || ($byuser && $byuser->identityhash!==$identity)) {
                throw new \invalid_parameter_exception('One of these accounts is already linked. No existing link was replaced.');
            }
            $link=$byidentity?:$byuser;
            if (!$link) {
                $link=(object)['userid'=>$userid,'identityhash'=>$identity,'issuer'=>$proof->issuer,'clerkid'=>$proof->subject,
                    'generation'=>bin2hex(random_bytes(16)),'active'=>1,'timecreated'=>time(),'timemodified'=>time()];
                $link->id=$DB->insert_record('trueagent_clerk_links',$link);
            } else if (!$link->active) {
                $link->active=1;$link->generation=bin2hex(random_bytes(16));$link->timemodified=time();
                $DB->update_record('trueagent_clerk_links',$link);
            }
            $transaction->allow_commit();return $link;
        } finally {$lock->release();}
    }
    public static function unlink(int $userid): void {
        global $DB;
        $lock=\core\lock\lock_config::get_lock_factory('webservice_trueagent')->get_lock('clerk_linking',3);
        if (!$lock) throw new \invalid_parameter_exception('Linking busy; retry.');
        try {
            $link=$DB->get_record('trueagent_clerk_links',['userid'=>$userid]);
            if ($link) {$link->active=0;$link->generation=bin2hex(random_bytes(16));$link->timemodified=time();$DB->update_record('trueagent_clerk_links',$link);}
        } finally {$lock->release();}
    }
    public static function request(string $url): string {
        global $SESSION;
        $requests=$SESSION->tlclerkrequests??[];
        $requests=array_filter($requests,static fn($r)=>$r->expires>time());
        if (count($requests)>=10) array_shift($requests);
        $nonce=bin2hex(random_bytes(32));
        $requests[$nonce]=(object)['url'=>$url,'expires'=>time()+600];$SESSION->tlclerkrequests=$requests;
        return $nonce;
    }
    public static function request_valid(string $nonce): bool {
        global $SESSION;
        return preg_match('/^[a-f0-9]{64}$/D',$nonce) && isset($SESSION->tlclerkrequests[$nonce]) && $SESSION->tlclerkrequests[$nonce]->expires>time();
    }
    public static function resume(object $link,string $request): \moodle_url {
        global $SESSION;
        $SESSION->tlclerkactive=(object)['id'=>$link->id,'userid'=>$link->userid,'generation'=>$link->generation,
            'request'=>$request,'expires'=>time()+600];
        if ($request!=='' && self::request_valid($request)) {
            return new \moodle_url($SESSION->tlclerkrequests[$request]->url,['via_clerk'=>$request]);
        }
        return new \moodle_url('/webservice/trueagent/account.php');
    }
}
