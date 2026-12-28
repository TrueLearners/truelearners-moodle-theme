<?php
defined('MOODLE_INTERNAL') || die();
if($hassiteconfig){$settings=new admin_settingpage('local_tlpwa',get_string('pluginname','local_tlpwa'));$settings->add(new admin_setting_configcheckbox('local_tlpwa/enabled',get_string('enabled','local_tlpwa'),get_string('enabled_desc','local_tlpwa'),0));$settings->add(new admin_setting_configtext('local_tlpwa/maxmb',get_string('maxbytes','local_tlpwa'),'Per course; limited to 1–20 MB.',20,PARAM_INT));$ADMIN->add('localplugins',$settings);}
