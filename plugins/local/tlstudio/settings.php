<?php
defined('MOODLE_INTERNAL') || die();
if ($hassiteconfig) {
 $ADMIN->add('localplugins',new admin_externalpage('local_tlstudio','TrueLearners homepage studio',new moodle_url('/local/tlstudio/index.php')));
}
