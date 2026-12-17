<?php
// TrueLearners for Moodle. Copyright 2026 TrueLearners.
// SPDX-License-Identifier: GPL-3.0-or-later

defined('MOODLE_INTERNAL') || die();

$settings->hidden = false;
if ($ADMIN->fulltree) {
    $tl = 'theme_truelearners';
    $settings->add(new admin_setting_heading("$tl/general", get_string('pluginname', $tl), get_string('settingsintro', $tl)));
    foreach (['tlhome', 'tlworkspace', 'tlmotion', 'tlglass'] as $key) {
        $settings->add(new admin_setting_configcheckbox("$tl/$key", get_string($key, $tl), '', 1));
    }
    $settings->add(new admin_setting_configtext("$tl/tlbrevo", get_string("tlbrevo", $tl), get_string("tlbrevodesc", $tl), \theme_truelearners\local\design::BREVO, PARAM_URL));
    foreach (['tlheadline' => 'Big dreams.', 'tlhighlight' => 'Zero tuition.', 'tlpitch' => get_string('defaultpitch', $tl)] as $key => $default) {
        $settings->add(new admin_setting_configtext("$tl/$key", get_string($key, $tl), '', $default, PARAM_TEXT));
    }
    $settings->add(new admin_setting_configtext("$tl/tlteam", get_string('tlteam', $tl),
        get_string('tlteamdesc', $tl), '/local/teamdirectory/index.php', '/^(?:\/[a-zA-Z0-9_.\-][a-zA-Z0-9_.\/\-]*)?$/'));
    $settings->add(new \theme_truelearners\local\page_setting("$tl/tlpages",
        get_string('tlpages', $tl), get_string('tlpagesdesc', $tl), '[]', PARAM_RAW));
    $settings->add(new admin_setting_configcheckbox("$tl/coursebanners", 'Show homepage course banners', '', 1));
    $settings->add(new admin_setting_configtextarea("$tl/sociallinks", 'Social links',
        'Add one link per line as Label | https://example.com. Known platforms get their brand icon.', '', PARAM_RAW_TRIMMED));

}

$ADMIN->add('themes', new admin_externalpage('theme_truelearners_prizes', 'TrueLearners prize catalog',
    new moodle_url('/theme/truelearners/prizes.php'), 'moodle/site:config'));

$ADMIN->add('themes', new admin_externalpage('theme_truelearners_studio', 'TrueLearners homepage studio',
    new moodle_url('/theme/truelearners/studio.php'), 'moodle/site:config'));
