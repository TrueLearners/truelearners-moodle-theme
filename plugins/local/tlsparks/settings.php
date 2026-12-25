<?php
defined('MOODLE_INTERNAL') || die();
if($hassiteconfig){
 $settings=new admin_settingpage('local_tlsparks','Sparks');
 $settings->add(new admin_setting_configcheckbox('local_tlsparks/birthdaymail','Send birthday surprises','Uses Moodle mail delivery, including Brevo SMTP when configured. Birthday links require the learner’s authenticated account.',0));
 $ADMIN->add('localplugins',$settings);
 $ADMIN->add('localplugins',new admin_externalpage('local_tlsparks_prizes','Sparks prize catalog',new moodle_url('/local/tlsparks/prizes.php')));
}
