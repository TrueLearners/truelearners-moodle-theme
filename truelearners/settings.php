<?php
// TrueLearners for Moodle. Copyright 2026 TrueLearners.
// SPDX-License-Identifier: GPL-3.0-or-later

defined('MOODLE_INTERNAL') || die();

$settings->hidden = false;
if ($ADMIN->fulltree) {
    $tl = 'theme_truelearners';
    $settings->add(new admin_setting_configtext("$tl/registrationheading",'Registration section heading','', 'How learning starts',PARAM_TEXT));
    $settings->add(new admin_setting_configtext("$tl/registrationtitle1",'Registration step 1 title','', 'Choose your course',PARAM_TEXT));
    $settings->add(new admin_setting_configtextarea("$tl/registrationbody1",'Registration step 1 description','', 'Explore the courses and find the subject you want to learn.',PARAM_TEXT));
    $settings->add(new admin_setting_configtext("$tl/registrationtitle2",'Registration step 2 title','', 'Register your learner',PARAM_TEXT));
    $settings->add(new admin_setting_configtextarea("$tl/registrationbody2",'Registration step 2 description','', 'Complete the registration form with your learner’s details.',PARAM_TEXT));
    $settings->add(new admin_setting_configtext("$tl/registrationtitle3",'Registration step 3 title','', 'Sign in',PARAM_TEXT));
    $settings->add(new admin_setting_configtextarea("$tl/registrationbody3",'Registration step 3 description','', 'Use your TrueLearners account to access your learning space.',PARAM_TEXT));
    $settings->add(new admin_setting_configtext("$tl/registrationtitle4",'Registration step 4 title','', 'Meet your tutor',PARAM_TEXT));
    $settings->add(new admin_setting_configtextarea("$tl/registrationbody4",'Registration step 4 description','', 'Check your course for session details and learning resources.',PARAM_TEXT));
    $settings->add(new admin_setting_configtext("$tl/registrationtitle5",'Registration step 5 title','', 'Keep your spark going',PARAM_TEXT));
    $settings->add(new admin_setting_configtextarea("$tl/registrationbody5",'Registration step 5 description','', 'Join your sessions, practise between lessons and collect Sparks.',PARAM_TEXT));

    $settings->add(new admin_setting_configcheckbox("$tl/marqueebuiltinpartners",'Include hosting, security and domain partners','Adds InterServer, Cloudflare and IONOS while retaining uploaded images.',1));
    $settings->add(new admin_setting_configcheckbox("$tl/marqueeenabled",'Show sponsor image ribbon','Hidden until enabled.',0));
    $settings->add(new admin_setting_configstoredfile("$tl/marqueeimages",'Sponsor images','Upload images in display order. Hosting storage and upload limits apply.','marquee',0,['maxfiles'=>-1,'accepted_types'=>['.png','.jpg','.jpeg','.webp']]));
    $settings->add(new admin_setting_configtextarea("$tl/marqueelinks",'Partner destinations','One entry per line, using filename | https://partner.example/path. TrueLearners referral UTM tags are added automatically.','',PARAM_TEXT));
    $settings->add(new admin_setting_configtextarea("$tl/marqueenames",'Partner company names','One entry per line: filename | Company name. HCB and DataCamp are recognized automatically.','',PARAM_TEXT));
    $settings->add(new admin_setting_configtextarea("$tl/marqueecaptions",'Optional image captions','One entry per line, using filename | description. Descriptions also provide accessible image labels.','',PARAM_TEXT));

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

