<?php
// This file is part of Moodle - http://moodle.org/
require(__DIR__ . '/../../config.php');

// Set a trusted local post-login destination before Moodle's login page
// captures the gateway page as the HTTP referrer.
$context = context_system::instance();
$SESSION->wantsurl = (new moodle_url('/my/'))->out(false);
redirect(new moodle_url('/login/index.php', ['loginredirect' => 0]));
