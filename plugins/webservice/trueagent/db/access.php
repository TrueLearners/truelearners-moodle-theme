<?php
defined('MOODLE_INTERNAL') || die();
$capabilities = ['webservice/trueagent:use'=>[
    'captype'=>'write','contextlevel'=>CONTEXT_SYSTEM,
    'archetypes'=>['user'=>CAP_ALLOW,'manager'=>CAP_ALLOW,'editingteacher'=>CAP_ALLOW,'teacher'=>CAP_ALLOW],
]];
