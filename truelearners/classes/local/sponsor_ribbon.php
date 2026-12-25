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
        $context=\context_system::instance();
        $captions=[];
        foreach (preg_split('/\R/',(string)get_config('theme_truelearners','marqueecaptions')) as $line) {
            $parts=explode('|',$line,2);
            if(count($parts)===2)$captions[trim($parts[0])]=trim($parts[1]);
        }
        $links=[];
        foreach(preg_split('/\R/',(string)get_config('theme_truelearners','marqueelinks')) as $line){
            $parts=explode('|',$line,2);
            if(count($parts)===2)$links[trim($parts[0])]=self::partner_url(trim($parts[1]));
        }
        $items=[];
        foreach(get_file_storage()->get_area_files($context->id,'theme_truelearners','marquee',0,'sortorder,filename',false) as $file) {
            if(!$file->is_valid_image())continue;
            $caption=$captions[$file->get_filename()]??'';
            $items[]=['url'=>\moodle_url::make_pluginfile_url($context->id,'theme_truelearners','marquee',0,'/',$file->get_filename())->out(false),
                'href'=>$links[$file->get_filename()]??'','caption'=>$caption,'alt'=>$caption?:pathinfo($file->get_filename(),PATHINFO_FILENAME)];
        }
        return $items?['sponsorribbon'=>['items'=>$items]]:[];
    }
}
