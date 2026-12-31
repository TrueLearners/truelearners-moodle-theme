<?php
namespace local_tlentry\local;
defined('MOODLE_INTERNAL') || die();
final class media {
 public static function slides():array {if(!get_config('local_tlentry','carouselenabled'))return []; $captions=[];foreach(preg_split('/\R/',(string)get_config('local_tlentry','carouselcaptions')) as $line){$p=explode('|',$line,2);if(count($p)===2)$captions[trim($p[0])]=trim($p[1]);}$out=[];$context=\context_system::instance();foreach(get_file_storage()->get_area_files($context->id,'local_tlentry','carousel',0,'sortorder,filename',false) as $file){if(!in_array($file->get_mimetype(),['image/jpeg','image/png','image/webp']))continue;$out[]=['caption'=>$captions[$file->get_filename()]??'','url'=>\moodle_url::make_pluginfile_url($context->id,'local_tlentry','carousel',0,$file->get_filepath(),$file->get_filename())->out(false)];}return $out;}
 public static function testimonials():array {$out=[];foreach(preg_split('/\R/',(string)get_config('local_tlentry','testimonials')) as $line){$p=explode('|',$line,2);if(count($p)===2&&trim($p[1])!=='')$out[]=['author'=>trim($p[0]),'quote'=>trim($p[1])];}return $out;}
}
