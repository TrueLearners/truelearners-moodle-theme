<?php
// TrueLearners for Moodle. Copyright 2026 TrueLearners.
// SPDX-License-Identifier: GPL-3.0-or-later
namespace theme_truelearners\local;

defined('MOODLE_INTERNAL') || die();

final class design {
    public const BREVO = 'https://c26c3803.sibforms.com/v2/serve/MUIFAGA67KcvfBECzYKtu99_w-W2HrzW4UV2LTxEqjVGVpxspQjRGeQhzKw0y2R8IHxiGJDmtd-5_lOLwp1HivuUzYCuPIhy48_hQsyrg_NH3qmRddHBSyFD6VW2wGhkS0h6dFJMCrwDO2Wdx5z_f6qOB_gtCseXxC3uOhxGpu9fQvnijO-ExVvghHplJTvT8chdPHmFZE9EMUKAxA==';

    public static function usehome(\moodle_page $page): bool {
        return ($GLOBALS['SCRIPT'] ?? '') === '/index.php' && !$page->user_is_editing()
            && ($page->theme->settings->tlhome ?? true);
    }

    public static function attach(\moodle_page $page, string $mode): void {
        $s = $page->theme->settings;
        $page->add_body_class('tl-site');
        $page->add_body_class('tl-' . $mode);
        if ($mode === 'home') {
            $page->add_body_class('tl-preset-'.home_layout::get()['preset']);
        }
        if ($s->tlglass ?? true) {
            $page->add_body_class('tl-glass');
        }
        if (($s->tlworkspace ?? true) && !in_array($mode, ['home','custom','team'], true)) {
            $page->add_body_class('tl-work');
        }
        if ($mode !== 'team' && ($s->tlmotion ?? true)) {
            $page->add_body_class('tl-motion');
        }
        $page->requires->css(new \moodle_url('/theme/truelearners/assets/site.css', ['v'=>2026121802]));
        // No module loader or React dependency for scrolling and guest popup resilience.
        $page->requires->js('/theme/truelearners/assets/shell.js');
        if ($mode !== 'team') {
            $page->requires->js('/theme/truelearners/assets/scroll.js');
            if ($mode === 'home') {
                $page->requires->js_call_amd('theme_truelearners/public-lazy', 'init');
                $page->requires->js_call_amd('theme_truelearners/home-widgets', 'init');
            }
        }
    }

    public static function home(\moodle_page $page): array {
        $settings = $page->theme->settings;
        $legacy = self::content();
        return [
            'firstline' => $settings->tlheadline ?? 'Big dreams.',
            'secondline' => $settings->tlhighlight ?? 'Zero tuition.',
            'pitch' => $settings->tlpitch ?? get_string('defaultpitch', 'theme_truelearners'),
            'teamurl' => trim($settings->tlteam ?? '/local/teamdirectory/index.php'),
            'coursesurl' => (new \moodle_url('/course/index.php'))->out(false),
            'tunnelassets' => (new \moodle_url('/theme/truelearners/assets'))->out(false),
            'book' => (new \moodle_url('/theme/truelearners/assets/book.webp'))->out(false),
            'links' => pages::links(),
        ] + $legacy + home_layout::output();
    }

    // Read content fields only. No parent config, renderers or inherited templates.
    private static function content(): array {
        global $DB;
        $old = (array)get_config('theme_moove');
        $copy = static fn($name) => empty($old[$name]) ? '' :
            format_text($old[$name], FORMAT_HTML, ['context'=>\context_system::instance(), 'filter'=>true]);
        $result = ['intro'=>$copy('marketingcontent'), 'numberscontent'=>$copy('numbersfrontpagecontent')];
        if (!empty($old['numbersfrontpage'])) {
            $result['totals'] = [
                'users'=>max(0, $DB->count_records('user', ['deleted'=>0, 'suspended'=>0]) - 1),
                'courses'=>max(0, $DB->count_records('course', ['visible'=>1]) - 1),
            ];
        }
        if (!empty($old['displaymarketingbox'])) {
            $title = trim(strip_tags($copy('marketingheading')));
            if ($title && strcasecmp($title, 'Free Tutoring for All') !== 0) {
                $result['mission'] = $title;
            }
            for ($i=1; $i<=4; $i++) {
                $name = 'marketing' . $i;
                if (!empty($old[$name.'heading']) || !empty($old[$name.'content'])) {
                    $result['benefits'][] = ['title'=>strip_tags($copy($name.'heading')), 'body'=>$copy($name.'content'), 'plate'=>$i];
                }
            }
        } else if (!array_key_exists('displaymarketingbox', $old)) {
            $result['intro'] = get_string('missionintro', 'theme_truelearners');
            for ($i = 1; $i <= 4; $i++) {
                $result['benefits'][] = [
                    'title' => get_string('benefittitle' . $i, 'theme_truelearners'),
                    'body' => get_string('benefitbody' . $i, 'theme_truelearners'),
                    'plate' => $i,
                ];
            }
        } else {
            $result['intro'] = '';
        }
        for ($i=1; $i <= (int)($old['faqcount'] ?? 0); $i++) {
            if (!empty($old['faqquestion'.$i]) && !empty($old['faqanswer'.$i])) {
                $result['questions'][] = ['question'=>strip_tags($copy('faqquestion'.$i)), 'answer'=>$copy('faqanswer'.$i)];
            }
        }
        for ($i=1; $i <= (int)($old['slidercount'] ?? 0); $i++) {
            $image = '';
            if (!empty($old['sliderimage'.$i])) {
                $image = \moodle_url::make_pluginfile_url(\context_system::instance()->id, 'theme_moove',
                    'sliderimage'.$i, 0, '/', basename($old['sliderimage'.$i]))->out(false);
            }
            if ($image || !empty($old['slidertitle'.$i]) || !empty($old['slidercap'.$i])) {
                $result['slides'][] = ['image'=>$image, 'title'=>strip_tags($copy('slidertitle'.$i)), 'text'=>$copy('slidercap'.$i)];
            }
        }
        $result['hasfaq'] = !empty($result['questions']);
        $result['hasbenefits'] = !empty($result['benefits']) || !empty($result['intro']);
        return $result;
    }
}
