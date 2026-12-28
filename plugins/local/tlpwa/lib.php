<?php
defined('MOODLE_INTERNAL') || die();
function local_tlpwa_before_standard_html_head(){
 global $PAGE;
 if(!get_config('local_tlpwa','enabled')||!is_https()||in_array($PAGE->pagelayout,['popup','embedded','secure','maintenance']))return '';
 $PAGE->requires->js(new moodle_url('/local/tlpwa/assets/register.js',['v'=>2026122800]));
 return html_writer::empty_tag('link',['rel'=>'manifest','href'=>(new moodle_url('/local/tlpwa/manifest.php'))->out(false)]).html_writer::empty_tag('meta',['name'=>'theme-color','content'=>'#123c35']);
}
function local_tlpwa_extend_navigation_user_settings($navigation,$user,$usercontext,$course,$coursecontext){global $USER;if(get_config('local_tlpwa','enabled')&&(int)$user->id===(int)$USER->id)$navigation->add(get_string('pluginname','local_tlpwa'),new moodle_url('/local/tlpwa/index.php'),navigation_node::TYPE_SETTING);}
