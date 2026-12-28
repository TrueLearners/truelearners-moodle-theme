<?php
namespace local_tlpwa\local;
defined('MOODLE_INTERNAL') || die();
final class exporter {
 public static function course(int $id):array {
  global $DB,$USER;
  $course=get_course($id);require_login($course);$context=\context_course::instance($id);require_capability('local/tlpwa:download',$context);
  $info=get_fast_modinfo($course);$max=min(20,max(1,(int)get_config('local_tlpwa','maxmb')))*1048576;$used=0;$sections=[];
  foreach($info->get_section_info_all() as $section){if(!$section->uservisible)continue;$items=[];
   foreach($info->sections[$section->section]??[] as $cmid){$cm=$info->get_cm($cmid);if(!$cm->uservisible||!$cm->has_view())continue;$mc=\context_module::instance($cmid);$item=['name'=>format_string($cm->name),'type'=>$cm->modname,'online'=>(new \moodle_url('/mod/'.$cm->modname.'/view.php',['id'=>$cmid]))->out(false),'text'=>'','files'=>[]];
    if($cm->modname==='page'&&has_capability('mod/page:view',$mc)){$p=$DB->get_record('page',['id'=>$cm->instance], '*',MUST_EXIST);$item['text']=html_to_text(format_text($p->content,$p->contentformat,['context'=>$mc,'filter'=>false]));}
    else if($cm->modname==='book'&&has_capability('mod/book:read',$mc)){$parts=[];foreach($DB->get_records('book_chapters',['bookid'=>$cm->instance,'hidden'=>0],'pagenum') as $p)$parts[]=format_string($p->title)."\n\n".html_to_text(format_text($p->content,$p->contentformat,['context'=>$mc,'filter'=>false]));$item['text']=implode("\n\n",$parts);}
    else if(in_array($cm->modname,['resource','folder'])){if(!has_capability('mod/'.$cm->modname.':view',$mc))continue;foreach(get_file_storage()->get_area_files($mc->id,'mod_'.$cm->modname,'content',0,'filepath,filename',false) as $file){if(!in_array($file->get_mimetype(),['application/pdf','image/png','image/jpeg','image/webp','text/plain']))continue;$used+=$file->get_filesize();if($used>$max)throw new \moodle_exception('invalidparameter','error','','Course exceeds the offline size limit');$item['files'][]=['name'=>$file->get_filename(),'mime'=>$file->get_mimetype(),'data'=>base64_encode($file->get_content())];}}
    $used+=strlen($item['text']);if($used>$max)throw new \moodle_exception('invalidparameter');$items[]=$item;
   }
   $sections[]=['name'=>get_section_name($course,$section),'items'=>$items];
  }
  return ['courseid'=>$id,'userid'=>(int)$USER->id,'name'=>format_string($course->fullname),'saved'=>time(),'expires'=>time()+604800,'sections'=>$sections];
 }
}
