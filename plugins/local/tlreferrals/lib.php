<?php
defined('MOODLE_INTERNAL') || die();
function local_tlreferrals_extend_navigation_user_settings($navigation,$user,$usercontext,$course,$coursecontext){global $USER;if((int)$user->id===(int)$USER->id)$navigation->add('Refer and earn',new moodle_url('/local/tlreferrals/index.php'),navigation_node::TYPE_SETTING);}
