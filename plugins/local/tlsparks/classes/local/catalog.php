<?php
namespace local_tlsparks\local;
defined('MOODLE_INTERNAL') || die();
final class catalog {
 public static function migrate(): void {
  if(get_config('local_tlsparks','catalog_migrated'))return;
  $lock=\core\lock\lock_config::get_lock_factory('local_tlsparks')->get_lock('catalog_migration',10);
  if(!$lock)throw new \moodle_exception('locktimeout');
  try{
   if(get_config('local_tlsparks','catalog_migrated'))return;
   $ctx=\context_system::instance();$fs=get_file_storage();
   foreach((array)get_config('theme_truelearners') as $key=>$value){
    if(!preg_match('/^prize_(\d+)$/D',$key,$m))continue;
    if(get_config('local_tlsparks',$key)===false)set_config($key,$value,'local_tlsparks');
    foreach($fs->get_area_files($ctx->id,'theme_truelearners','prize',(int)$m[1],'id',false) as $f){
     if(!$fs->file_exists($ctx->id,'local_tlsparks','prize',(int)$m[1],$f->get_filepath(),$f->get_filename()))
      $fs->create_file_from_storedfile(['contextid'=>$ctx->id,'component'=>'local_tlsparks','filearea'=>'prize','itemid'=>(int)$m[1],'filepath'=>$f->get_filepath(),'filename'=>$f->get_filename()],$f);
    }
   }
   set_config('catalog_migrated',1,'local_tlsparks');
  }finally{$lock->release();}
 }
}
