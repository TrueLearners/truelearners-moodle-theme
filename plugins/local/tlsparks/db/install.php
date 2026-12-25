<?php
defined('MOODLE_INTERNAL') || die();
function xmldb_local_tlsparks_install(){
 $menu=(string)get_config(null,'customusermenuitems');
 $url='/local/tlsparks/index.php';
 if(!str_contains($menu,$url))set_config('customusermenuitems',trim($menu)."\nMy Sparks|".$url."|i/star");
}
