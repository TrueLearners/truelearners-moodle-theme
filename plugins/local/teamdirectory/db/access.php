<?php
defined('MOODLE_INTERNAL') || die();

$capabilities = [
    'local/teamdirectory:manage' => [
        'riskbitmask' => RISK_SPAM | RISK_XSS,
        'captype' => 'write',
        'contextlevel' => CONTEXT_SYSTEM,
        // No non-admin archetype is granted. Site administrators inherit
        // the capability through the normal site configuration permissions.
    ],
];
