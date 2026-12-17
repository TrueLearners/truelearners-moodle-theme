<?php
// TrueLearners for Moodle. Copyright 2026 TrueLearners.
// SPDX-License-Identifier: GPL-3.0-or-later

namespace theme_truelearners\local;

defined('MOODLE_INTERNAL') || die();

final class pages {
    // Keep settings small. This editor is intended for short public information pages.
    public static function parse(string $raw): ?array {
        if (strlen($raw) > 48000) {
            return null;
        }
        $rows = json_decode($raw, true, 10);
        if (!is_array($rows) || !array_is_list($rows) || count($rows) > 20) {
            return null;
        }
        $result = [];
        foreach ($rows as $row) {
            if (!is_array($row) || !is_string($row['title'] ?? null) || trim($row['title']) === ''
                    || !is_string($row['slug'] ?? null) || !preg_match('/^[a-z][a-z0-9-]{0,69}$/D', $row['slug'])
                    || isset($result[$row['slug']]) || !in_array($row['access'] ?? '', ['public', 'members', 'draft'], true)
                    || !is_bool($row['listed'] ?? null) || !is_array($row['blocks'] ?? null)
                    || !array_is_list($row['blocks']) || count($row['blocks']) > 20) {
                return null;
            }
            foreach ($row['blocks'] as $block) {
                foreach (['heading', 'text', 'link', 'label'] as $key) {
                    if (!is_string($block[$key] ?? null)) {
                        return null;
                    }
                }
                $url = $block['link'];
                if ($url !== '' && (!preg_match('~^(?:/(?!/)|https://[^/])~i', $url)
                        || preg_match('/[\x00-\x20\x7f]/', $url) || str_contains($url, chr(92))
                        || trim($block['label']) === '')) {
                    return null;
                }
            }
            $result[$row['slug']] = $row;
        }
        return $result;
    }

    public static function all(): array {
        return self::parse((string)get_config('theme_truelearners', 'tlpages')) ?? [];
    }

    public static function url(string $slug): \moodle_url {
        return new \moodle_url('/theme/truelearners/view.php', ['page' => $slug]);
    }

    public static function links(): array {
        $links = [];
        foreach (self::all() as $row) {
            if ($row['access'] === 'public' && $row['listed']) {
                $links[] = ['title' => $row['title'], 'url' => self::url($row['slug'])->out(false)];
            }
        }
        return $links;
    }
}
