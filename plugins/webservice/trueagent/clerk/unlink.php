<?php
// SPDX-License-Identifier: GPL-3.0-or-later
require_once(__DIR__.'/../../../config.php');
require_login(null,false);require_sesskey();
if ($_SERVER['REQUEST_METHOD']!=='POST' || isguestuser() || !is_https() || (int)optional_param('confirm',0,PARAM_BOOL)!==1) throw new invalid_parameter_exception('Confirmed POST required');
\webservice_trueagent\local\clerk_identity::unlink($USER->id);
unset($SESSION->tlclerkproof,$SESSION->tlclerkactive,$SESSION->tlclerkchallenge);
if (!empty($SESSION->tlclerksignin)) require_logout();
redirect(new moodle_url('/webservice/trueagent/account.php'),'Clerk disconnected. Associated Clerk connections are revoked. Moodle login remains available.');
