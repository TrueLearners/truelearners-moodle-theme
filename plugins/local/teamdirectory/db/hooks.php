<?php
defined('MOODLE_INTERNAL') || die();

$callbacks = [
    [
        'hook' => \core\hook\navigation\primary_extend::class,
        'callback' => [\local_teamdirectory\hooks\navigation::class, 'extend_primary'],
        'priority' => 500,
    ],
];
