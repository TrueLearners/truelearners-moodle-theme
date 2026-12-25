<?php
defined('MOODLE_INTERNAL') || die();
if($hassiteconfig){$settings=new admin_settingpage('local_tlaccounts','Learning accounts');$settings->add(new admin_setting_configcheckbox('local_tlaccounts/gravatar','Use Gravatar when no Moodle photo exists','Gravatar receives an email-derived hash when an account picture is displayed. Uploaded Moodle photos take precedence.',0));$ADMIN->add('localplugins',$settings);}
