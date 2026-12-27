<?php
// SPDX-License-Identifier: GPL-3.0-or-later
namespace theme_truelearners\local;
defined('MOODLE_INTERNAL') || die();
final class sponsor_ribbon {
    public static function partner_url(string $url): string {
        $parts=parse_url(trim($url));
        if(!$parts||($parts['scheme']??'')!=='https'||empty($parts['host'])||isset($parts['user'])||isset($parts['pass'])||preg_match('/[\\x00-\\x20]/',$url))return '';
        return (new \moodle_url(trim($url),['utm_source'=>'truelearners.org','utm_medium'=>'referral','utm_campaign'=>'partners']))->out(false);
    }
    public static function data(): array {
        if (!get_config('theme_truelearners','marqueeenabled')) return [];
        if(class_exists(home_layout::class)&&!home_layout::get()['sponsor'])return [];
        $context=\context_system::instance();
        $captions=[];
        foreach (preg_split('/\R/',(string)get_config('theme_truelearners','marqueecaptions')) as $line) {
            $parts=explode('|',$line,2);
            if(count($parts)===2)$captions[trim($parts[0])]=trim($parts[1]);
        }
        $names=[];
        foreach(preg_split('/\R/',(string)get_config('theme_truelearners','marqueenames')) as $line){$parts=explode('|',$line,2);if(count($parts)===2)$names[trim($parts[0])]=trim($parts[1]);}
        $links=[];
        foreach(preg_split('/\R/',(string)get_config('theme_truelearners','marqueelinks')) as $line){
            $parts=explode('|',$line,2);
            if(count($parts)===2)$links[trim($parts[0])]=self::partner_url(trim($parts[1]));
        }
        $items=[];
        foreach(get_file_storage()->get_area_files($context->id,'theme_truelearners','marquee',0,'sortorder,filename',false) as $file) {
            if(!$file->is_valid_image())continue;
            $caption=$captions[$file->get_filename()]??'';
            $hint=strtolower($file->get_filename().' '.$caption.' '.($links[$file->get_filename()]??''));
            $name=$names[$file->get_filename()]??(str_contains($hint,'datacamp')?'DataCamp':(preg_match('/hcb|hack.?club|fiscal sponsor/',$hint)?'HCB':ucwords(str_replace(['-','_'],' ',pathinfo($file->get_filename(),PATHINFO_FILENAME)))));
            $items[]=['name'=>$name,'url'=>\moodle_url::make_pluginfile_url($context->id,'theme_truelearners','marquee',0,'/',$file->get_filename())->out(false),
                'href'=>$links[$file->get_filename()]??'','caption'=>$caption,'alt'=>$caption?:pathinfo($file->get_filename(),PATHINFO_FILENAME)];
        }
        if(get_config('theme_truelearners','marqueebuiltinpartners')!== '0'){
            $defaults=[['interserver.png','InterServer','Hosting','https://www.interserver.net/'],['cloudflare.ico','Cloudflare','Project Galileo','https://www.cloudflare.com/galileo/'],['ionos.png','IONOS','Domain','https://aklam.io/2dBUDHRx']];
            foreach($defaults as [$image,$name,$caption,$url]){
                $found=false;foreach($items as $item)if(str_contains(strtolower($item['alt'].' '.$item['url'].' '.$item['href']),strtolower($name)))$found=true;
                if(!$found)$items[]=['url'=>(new \moodle_url('/theme/truelearners/assets/partners/'.$image))->out(false),'name'=>$name,'caption'=>$caption,'alt'=>$name,'href'=>self::partner_url($url)];
            }
        }
        return $items?['sponsorribbon'=>['items'=>$items]]:[];
    }
}
