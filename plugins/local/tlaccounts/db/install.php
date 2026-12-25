<?php
defined('MOODLE_INTERNAL') || die();
function xmldb_local_tlaccounts_install(){
 $menu=(string)get_config(null,'customusermenuitems');
 $url='/local/tlaccounts/index.php';
 if(!str_contains($menu,$url))set_config('customusermenuitems',trim($menu)."\nSwitch account|".$url."|i/star");
}
