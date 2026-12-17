<?php
// TrueLearners for Moodle. Copyright 2026 TrueLearners.
// SPDX-License-Identifier: GPL-3.0-or-later
defined('MOODLE_INTERNAL') || die();

$THEME->name = 'truelearners';
$THEME->parents = [];
$THEME->sheets = [];
$THEME->editor_sheets = [];
$THEME->usefallback = false;
$THEME->enable_dock = false;
$THEME->yuicssmodules = [];
$THEME->rendererfactory = 'theme_overridden_renderer_factory';
$THEME->requiredblocks = '';
$THEME->addblockposition = BLOCK_ADDBLOCK_POSITION_FLATNAV;
$THEME->iconsystem = \core\output\icon_system::FONTAWESOME;
$THEME->haseditswitch = true;
$THEME->usescourseindex = true;
$THEME->activityheaderconfig = ['notitle' => true];
// Define each Moodle 4.5 layout, including the isolated assessment and embedded views.
$THEME->layouts = [];
foreach (['base','standard','course','coursecategory','incourse','frontpage','admin','mycourses',
         'mydashboard','mypublic','login','popup','frametop','embedded','maintenance','print','redirect',
         'report','secure'] as $tlname) {
    $tlminimal = in_array($tlname, ['login','popup','frametop','embedded','maintenance','print','redirect','secure'], true);
    $tlblocks = !$tlminimal && $tlname !== 'base' || in_array($tlname, ['secure','embedded'], true);
    $tloptions = [];
    if (in_array($tlname, ['frontpage','mycourses','mydashboard','popup'], true)) {
        $tloptions['nonavbar'] = true;
    }
    if ($tlminimal) {
        $tloptions['nofooter'] = true;
        $tloptions['noactivityheader'] = true;
        $tloptions['nocoursefooter'] = true;
        $tloptions['nologinlinks'] = true;
    }
    if ($tlname === 'secure') {
        $tloptions['noactivityheader'] = false;
        $tloptions['activityheader'] = ['notitle' => false];
    }
    $THEME->layouts[$tlname] = [
        'file' => $tlminimal ? 'minimal.php' : 'site.php',
        'regions' => $tlblocks ? ['side-pre'] : [],
        'defaultregion' => $tlblocks ? 'side-pre' : '',
        'options' => $tloptions,
    ];
}
unset($tlname, $tlminimal, $tlblocks, $tloptions);
