<?php
// TrueLearners for Moodle. Copyright 2026 TrueLearners.
// SPDX-License-Identifier: GPL-3.0-or-later
namespace theme_truelearners\output;

defined('MOODLE_INTERNAL') || die();

class core_renderer extends \core\output\core_renderer {
    public function tlmail(): string {
        if ($this->page->pagelayout === 'login' || str_starts_with($GLOBALS['SCRIPT'] ?? '', '/local/tlentry/')) {
            return '';
        }
        $url = $this->page->theme->settings->tlbrevo ?? \theme_truelearners\local\design::BREVO;
        return preg_match('~^https://[a-zA-Z0-9.-]+\.sibforms\.com/~', $url) ? $url : '';
    }

    // Compatibility channel for attached plugins implementing the Moove header callback.
    public function tlcallbacks(): string {
        $html = '';
        foreach ((get_plugins_with_function('moove_additional_header', 'lib.php', true, true) ?: []) as $plugins) {
            foreach ($plugins as $callback) {
                if (is_callable($callback)) {
                    $html .= $callback();
                }
            }
        }
        return $html;
    }

    public function tlfooter(): string {
        global $CFG;
        $values = (array)get_config('theme_moove');
        $contacts = [];
        foreach (['mail'=>'Email', 'mobile'=>'Phone','website'=>'Website','facebook'=>'Facebook',
                'instagram'=>'Instagram','twitter'=>'Twitter','linkedin'=>'LinkedIn','youtube'=>'YouTube',
                'whatsapp'=>'WhatsApp','telegram'=>'Telegram'] as $field => $label) {
            $v = trim((string)($values[$field] ?? ''));
            if ($field === 'website' && preg_match('~^[[:alnum:].-]+\\.[a-z]{2,}(/.*)?$~i', $v)) { $v = 'https://' . $v; }
            if ($v === '') {
                continue;
            }
            if ($field === 'mail' && validate_email($v)) {
                $url = 'mailto:' . $v;
                $label = $v;
            } else if ($field === 'mobile') {
                $url = 'tel:' . preg_replace('/[^+0-9]/', '', $v);
                $label = $v;
            } else if (preg_match('~^https?://~i', $v)) {
                $url = $v;
            } else if ($field === 'whatsapp' && preg_match('/^[0-9 +()-]+$/', $v)) {
                $url = 'https://wa.me/' . preg_replace('/\D/', '', $v);
            } else if ($field === 'telegram' && preg_match('/^@?[a-z0-9_]+$/i', $v)) {
                $url = 'https://t.me/' . ltrim($v, '@');
            } else {
                continue;
            }
            $contacts[$url] = ['name'=>$label,'url'=>$url,'icon'=>self::social_icon($url)];
        }
        foreach (preg_split('/\R/u', (string)get_config('theme_truelearners', 'sociallinks')) as $line) {
            [$label, $url] = array_map('trim', array_pad(explode('|', $line, 2), 2, ''));
            if ($label !== '' && filter_var($url, FILTER_VALIDATE_URL) && preg_match('~^https?://~i', $url)) {
                $contacts[$url] = ['name'=>$label,'url'=>$url,'icon'=>self::social_icon($url)];
            }
        }
        $mobile = !empty($CFG->enablemobilewebservice);
        $ios = $mobile ? get_config('tool_mobile','iosappid') : false;
        $android = $mobile ? get_config('tool_mobile','androidappid') : false;
        $setup = $mobile ? get_config('tool_mobile','setuplink') : false;
        $extra = ($CFG->additionalhtmlfooter ?? '') . ($CFG->additionalhtmlbottomofbody ?? '');
        $legacy = str_contains($extra, '81-2908499') && stripos($extra, 'All Rights Reserved') !== false;
        return $this->render_from_template('theme_truelearners/footerlinks', [
            'year'=>date('Y'), 'contacts'=>array_values($contacts), 'legal'=>!$legacy,
            'setup'=> $setup && preg_match('~^https://~', $setup) ? $setup : false,
            'ios'=>$ios, 'android'=>$android,
            'credit'=>stripos($extra . ($CFG->additionalhtmltopofbody ?? ""), 'interserver.net') === false,
        ]);
    }

    private static function social_icon(string $url): string {
        $host = strtolower(parse_url($url, PHP_URL_HOST) ?? '');
        $icons = ['facebook.com'=>'facebook-f','instagram.com'=>'instagram','x.com'=>'twitter','twitter.com'=>'twitter',
            'linkedin.com'=>'linkedin-in','youtube.com'=>'youtube','youtu.be'=>'youtube','wa.me'=>'whatsapp',
            'whatsapp.com'=>'whatsapp','telegram.org'=>'telegram-plane','t.me'=>'telegram-plane',
            'tiktok.com'=>'tiktok','discord.com'=>'discord','discord.gg'=>'discord','github.com'=>'github'];
        foreach ($icons as $domain=>$brand) {
            if ($host === $domain || str_ends_with($host, '.'.$domain)) {
                return 'fab fa-'.$brand;
            }
        }
        return match (strtolower(parse_url($url, PHP_URL_SCHEME) ?? '')) {
            'mailto'=>'fas fa-envelope', 'tel'=>'fas fa-phone', default=>'fas fa-link',
        };
    }
}
