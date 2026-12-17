<?php
// TrueLearners for Moodle. Copyright 2026 TrueLearners.
// SPDX-License-Identifier: GPL-3.0-or-later

namespace theme_truelearners\local;

defined('MOODLE_INTERNAL') || die();

final class page_setting extends \admin_setting_configtextarea {
    public function validate($data) {
        return pages::parse((string)$data) === null ? get_string('badpages', 'theme_truelearners') : true;
    }

    public function output_html($data, $query = '') {
        global $PAGE;
        if (($GLOBALS['SCRIPT'] ?? '') === '/admin/settings.php' && $query === '') {
            $PAGE->requires->js_call_amd('theme_truelearners/editor-lazy', 'init',
                [$this->get_id(), pages::url('example')->out(false)]);
        }
        return parent::output_html($data, $query);
    }
}
