<?php
// SPDX-License-Identifier: GPL-3.0-or-later
namespace local_trueagent;

defined('MOODLE_INTERNAL') || die();

final class ui {
    public static function available(): bool {
        global $CFG, $PAGE;
        return !during_initial_install() && (!isset($CFG->forcelogin) || !$CFG->forcelogin || isloggedin()) &&
            !in_array($PAGE->pagelayout, ['login','secure','embedded','maintenance','popup','print','redirect','frametop'], true);
    }

    public static function head(\core\hook\output\before_standard_head_html_generation $hook): void {
        if (self::available()) {
            $hook->add_html(\html_writer::empty_tag('link', ['rel'=>'stylesheet',
                'href'=>new \moodle_url('/local/trueagent/assets/trueagent.css',['v'=>2026121802])]));
        }
    }

    public static function footer(\core\hook\output\before_footer_html_generation $hook): void {
        global $PAGE;
        if (!self::available()) {
            return;
        }
        $PAGE->requires->js(new \moodle_url('/local/trueagent/assets/trueagent.js',['v'=>2026121802]));
        $PAGE->requires->js(new \moodle_url('/local/trueagent/assets/border-beam-search.js',['v'=>2026121802]));
        $tools = local\actions::allowed() && class_exists(\aiprovider_trueagent\local\profiles::class) && \aiprovider_trueagent\local\profiles::all('search');
        $overview = !empty(local\search::providers());
        $hook->add_html($hook->renderer->render_from_template('local_trueagent/command', [
            'agenturl'=>(new \moodle_url('/local/trueagent/search.php'))->out(false),
            'agentoverview'=>$overview, 'agenttools'=>$tools,
            'agentactions'=>(new \moodle_url('/local/trueagent/actions.php'))->out(false),
            'agentsesskey'=>($overview || $tools) ? sesskey() : '',
        ]));
    }
}
