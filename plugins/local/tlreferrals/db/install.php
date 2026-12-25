<?php
defined('MOODLE_INTERNAL') || die();
function xmldb_local_tlreferrals_install(){
 $menu=(string)get_config(null,'customusermenuitems');
 $url='/local/tlreferrals/index.php';
 if(!str_contains($menu,$url))set_config('customusermenuitems',trim($menu)."\nRefer and earn|".$url."|i/star");
}
