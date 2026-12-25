<?php
defined('MOODLE_INTERNAL') || die();
function local_tlaccounts_extend_navigation_user_settings($navigation,$user,$usercontext,$course,$coursecontext){global $USER;if((int)$user->id===(int)$USER->id)$navigation->add('Switch account',new moodle_url('/local/tlaccounts/index.php'),navigation_node::TYPE_SETTING);}
