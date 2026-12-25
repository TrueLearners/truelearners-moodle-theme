<?php
defined('MOODLE_INTERNAL') || die();
$observers=[['eventname'=>'\core\event\user_loggedin','callback'=>'\local_tlaccounts\local\accounts::loggedin'],['eventname'=>'\core\event\user_loggedout','callback'=>'\local_tlaccounts\local\accounts::loggedout']];
