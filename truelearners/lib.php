<?php
// TrueLearners for Moodle. Copyright 2026 TrueLearners.
// SPDX-License-Identifier: GPL-3.0-or-later
defined('MOODLE_INTERNAL') || die();

function theme_truelearners_page_init(moodle_page $page) {
    foreach (["bootstrap/bootstrap.min.css","fa/css/all.min.css","base.css"] as $file) {
        $page->requires->css(new moodle_url("/theme/truelearners/assets/" . $file, ["v" => 2026121800]));
    }
    $page->requires->js_call_amd("theme_truelearners/ui-lazy", "init");
    $script = $GLOBALS['SCRIPT'] ?? '';
    $layout = $page->pagelayout;
    if ($script === '/login/index.php') {
        $page->add_body_class('tl-signin');
        $page->requires->css(new moodle_url('/theme/truelearners/assets/login.css', ['v' => 2026121800]));
        $page->requires->js('/theme/truelearners/assets/login.js');
    }
    if (in_array($layout, ['maintenance','print','embedded','popup','secure','redirect','frametop','login'], true)
        || str_starts_with($script, '/local/tlentry/') || str_starts_with($script, '/login/')) {
        return;
    }
    if ($layout === 'frontpage' && \theme_truelearners\local\design::usehome($page)) {
        $page->requires->js(new moodle_url('/theme/truelearners/assets/sponsor-ribbon.js',['v'=>2026121813]));
        $mode = 'home';
    } else if ($script === '/theme/truelearners/view.php') {
        $mode = 'custom';
    } else if (str_starts_with($script, '/admin/') || $layout === 'admin') {
        $mode = 'admin';
    } else if (str_starts_with($script, '/user/') || $layout === 'mypublic') {
        $mode = 'profile';
    } else if (preg_match('~^/local/(teamdirectory|meettheteam)/~', $script)) {
        $mode = 'team';
    } else {
        $mode = ['/my/index.php'=>'dashboard', '/my/courses.php'=>'courses',
            '/course/view.php'=>'course', '/calendar/view.php'=>'calendar'][$script] ?? 'app';
    }
    \theme_truelearners\local\design::attach($page, $mode);
}

function theme_truelearners_pluginfile($course, $cm, $context, $filearea, $args, $forcedownload, array $options = []) {
    if ($context->contextlevel===CONTEXT_SYSTEM && $filearea==='marquee' && count($args)===2 && get_config('theme_truelearners','marqueeenabled')) {
        [$id,$name]=$args;
        $file=get_file_storage()->get_file($context->id,'theme_truelearners','marquee',(int)$id,'/',$name);
        if (!$file || !$file->is_valid_image()) return false;
        send_stored_file($file,3600,0,false,$options);
    }
    if ($context->contextlevel !== CONTEXT_SYSTEM || $filearea !== 'prize' || count($args) !== 2) {
        return false;
    }
    require_login();
    if (isguestuser()) {
        return false;
    }
    [$id, $name] = $args;
    $file = get_file_storage()->get_file($context->id, 'theme_truelearners', 'prize', (int)$id, '/', $name);
    if (!$file || !$file->is_valid_image()) {
        return false;
    }
    send_stored_file($file, 0, 0, $forcedownload, $options);
}
