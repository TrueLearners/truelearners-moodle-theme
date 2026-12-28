<?php
// SPDX-License-Identifier: GPL-3.0-or-later
namespace repository_tlgithub\local;
defined('MOODLE_INTERNAL') || die();
final class device_flow {
    public static function start(int $repoid): array {
        global $SESSION,$USER;
        $id=client::id();if(!preg_match('/^[A-Za-z0-9_.-]{5,100}$/D',$id))throw new \moodle_exception('notconfigured','repository_tlgithub');
        $data=client::oauth('https://github.com/login/device/code',['client_id'=>$id,'scope'=>'offline_access']);
        if(empty($data['device_code'])||empty($data['user_code'])) {
            $code=$data['error']??'';
            $known=['incorrect_client_credentials','device_flow_disabled','invalid_client','invalid_scope'];
            throw new \moodle_exception(in_array($code,$known,true)?'oauth_'.$code:'apifailed','repository_tlgithub');
        }
        $flows=(array)($SESSION->tlgithubflows??[]);foreach($flows as $k=>$f)if($f->expires<time())unset($flows[$k]);
        if(count($flows)>=5)array_shift($flows);
        $key=bin2hex(random_bytes(24));$interval=max(5,(int)($data['interval']??5));
        $flows[$key]=(object)['userid'=>(int)$USER->id,'repoid'=>$repoid,'clientid'=>$id,'device'=>$data['device_code'],'code'=>$data['user_code'],'expires'=>time()+min(900,max(1,(int)($data['expires_in']??900))),'interval'=>$interval,'next'=>time()+$interval,'state'=>'pending'];
        $SESSION->tlgithubflows=$flows;
        return ['flow'=>$key,'code'=>$data['user_code'],'interval'=>$interval];
    }
    public static function read(string $key,int $repoid): ?object {
        global $SESSION,$USER;
        if(!preg_match('/^[a-f0-9]{48}$/D',$key))return null;
        $flows=(array)($SESSION->tlgithubflows??[]);$f=$flows[$key]??null;
        return $f&&(int)$f->userid===(int)$USER->id&&(int)$f->repoid===$repoid&&hash_equals($f->clientid,client::id())?$f:null;
    }
    public static function poll(string $key,int $repoid): array {
        $f=self::read($key,$repoid);
        if(!$f)return ['status'=>'expired','message'=>'This Moodle connection request is no longer available. Start a fresh GitHub connection.'];
        if($f->state==='failed')return $f->failure;
        if($f->state==='complete')return ['status'=>'connected','message'=>'GitHub connected. Return to the file picker.'];
        if($f->expires<=time())return ['status'=>'expired','message'=>'The GitHub code expired. Start again to get a new code.'];
        if(time()<$f->next)return ['status'=>'pending','interval'=>max(1,$f->next-time()),'message'=>'Waiting for GitHub authorization…'];
        $f->next=time()+$f->interval;
        try{$data=client::oauth('https://github.com/login/oauth/access_token',['client_id'=>$f->clientid,'device_code'=>$f->device,'grant_type'=>'urn:ietf:params:oauth:grant-type:device_code']);}
        catch(\Throwable $error){return ['status'=>'retry','interval'=>$f->interval,'message'=>'Moodle could not reach GitHub. Your code is still valid; retrying shortly.'];}
        if(!empty($data['access_token'])){
            client::save($data);$f->state='complete';unset($f->device);
            return ['status'=>'connected','message'=>'GitHub connected. You can now choose a release ZIP.'];
        }
        $code=$data['error']??'unknown_response';
        if($code==='authorization_pending')return ['status'=>'pending','interval'=>$f->interval,'message'=>'Approve the code on GitHub. Moodle will check automatically.'];
        if($code==='slow_down'){$f->interval+=5;$f->next=time()+$f->interval;return ['status'=>'pending','interval'=>$f->interval,'message'=>'GitHub requested a longer wait. Checking again shortly.'];}
        $errors=['expired_token'=>'This GitHub code expired. Start again with a new code.','access_denied'=>'GitHub authorization was cancelled. Start again if you want to connect.','incorrect_client_credentials'=>'GitHub rejected the app Client ID. Check the repository settings.','bad_verification_code'=>'This GitHub connection code expired or was already used. Start a fresh connection.', 'incorrect_device_code'=>'GitHub could not match this connection code. Start again with a new code.','device_flow_disabled'=>'Enable Device Flow in your GitHub App settings.','unsupported_grant_type'=>'GitHub rejected the device authorization request. Contact the site administrator.'];
        if(isset($errors[$code])){$f->state='failed';$f->failure=['status'=>'failed','reason'=>$code,'message'=>$errors[$code].' ('.$code.')'];return $f->failure;}
        return ['status'=>'retry','reason'=>'unexpected_response','interval'=>$f->interval,'message'=>'GitHub returned an unexpected authorization response. Your request is retained; Moodle will retry until the code expires.'];
    }
}
