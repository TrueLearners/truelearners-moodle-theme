<?php
// SPDX-License-Identifier: GPL-3.0-or-later
defined('MOODLE_INTERNAL') || die();
require_once($CFG->dirroot.'/repository/lib.php');
class repository_tlgithub extends repository {
    public static function get_type_option_names(){return ['clientid','pluginname'];}
    public static function type_config_form($mform,$classname='repository'){
        parent::type_config_form($mform,$classname);
        $mform->addElement('text','clientid',get_string('clientid','repository_tlgithub'));$mform->setType('clientid',PARAM_TEXT);
        $mform->addElement('static','clientidhelp','',get_string('clientiddesc','repository_tlgithub'));
    }
    public function supported_filetypes(){return ['.zip'];}
    public function supported_returntypes(){return FILE_INTERNAL;}
    public function check_login(){return \repository_tlgithub\local\client::connected();}
    public function print_login(){
        $url=new moodle_url('/repository/tlgithub/connect.php',['repo_id'=>$this->id]);
        return ['login'=>[['type'=>'popup','name'=>get_string('connect','repository_tlgithub'),'url'=>$url->out(false)]]];
    }
    public function logout(){\repository_tlgithub\local\client::disconnect();return $this->print_login();}
    public function get_listing($path='',$page=''){
        global $OUTPUT;
        require_capability('repository/tlgithub:view',context_system::instance());
        $page=max(1,(int)$page);$result=['list'=>[],'dynload'=>true,'nosearch'=>true,'nologin'=>false,'page'=>$page,'pages'=>-1,'path'=>[['name'=>'GitHub releases','path'=>'']]];
        if($path===''){
            $repos=\repository_tlgithub\local\client::api('/user/repos?per_page=30&sort=updated&page='.$page);
            foreach($repos as $repo){$name=$repo['full_name']??'';if(!\repository_tlgithub\local\client::valid_repo($name))continue;$result['list'][]=['title'=>$name,'path'=>$name,'children'=>[],'thumbnail'=>$OUTPUT->image_url(file_folder_icon())->out(false)];}
        }else{
            if(!\repository_tlgithub\local\client::valid_repo($path))throw new invalid_parameter_exception('Invalid repository');
            $result['path'][]=['name'=>$path,'path'=>$path];
            $releases=\repository_tlgithub\local\client::api('/repos/'.$path.'/releases?per_page=30&page='.$page);
            foreach($releases as $release)foreach($release['assets']??[] as $asset){
                if(!preg_match('/\.zip$/iD',$asset['name']??''))continue;
                $source=base64_encode(json_encode(['repo'=>$path,'id'=>(int)$asset['id']]));
                $result['list'][]=['title'=>($release['tag_name']??'release').' · '.$asset['name'],'shorttitle'=>$asset['name'],'source'=>$source,'size'=>(int)$asset['size'],'datemodified'=>strtotime($asset['updated_at']??'now'),'thumbnail'=>$OUTPUT->image_url(file_extension_icon('plugin.zip'))->out(false)];
            }
        }
        return $result;
    }
    public function get_file($url,$filename=''){
        require_capability('repository/tlgithub:view',context_system::instance());
        $data=json_decode(base64_decode($url,true)?:'',true);
        if(!is_array($data)||!\repository_tlgithub\local\client::valid_repo($data['repo']??'')||!is_int($data['id']??null)||$data['id']<1)throw new invalid_parameter_exception('Invalid release selection');
        $meta=\repository_tlgithub\local\client::api('/repos/'.$data['repo'].'/releases/assets/'.$data['id']);
        if(!preg_match('/\.zip$/iD',$meta['name']??'')||($meta['size']??0)<1||$meta['size']>52428800)throw new invalid_parameter_exception('Select a release ZIP up to 50 MiB');
        $target=$this->prepare_file(clean_param($filename?:$meta['name'],PARAM_FILE));
        try{\repository_tlgithub\local\client::download($data['repo'],$data['id'],$target,(int)$meta['size'],$meta['digest']??'');}
        catch(Throwable $error){if(is_file($target))unlink($target);throw new repository_exception('downloadfailed','repository_tlgithub');}
        return ['path'=>$target,'url'=>'https://github.com/'.$data['repo'].'/releases'];
    }
}
