<?php
defined('MOODLE_INTERNAL') || die();
$observers=[['eventname'=>'\\core\\event\\user_loggedout','callback'=>'\\mod_truelearnerszoom\\local\\observer::logout']];
