<?php
// SPDX-License-Identifier: GPL-3.0-or-later
namespace theme_truelearners\local;

defined('MOODLE_INTERNAL') || die();

final class home_layout {
    public const BLOCKS = ['mission'=>'How we help', 'letters'=>'Student stories', 'learning'=>'Ways to learn',
        'faq'=>'Common questions', 'sponsor'=>'Partner ribbon below the book', 'enroll'=>'Enrollment'];
    public const PRESETS = ['classic'=>'School paper','ink'=>'Teal ink','linen'=>'Warm linen'];

    public static function get(): array {
        $defaults = ['preset'=>'classic','order'=>array_keys(self::BLOCKS)];
        foreach (self::BLOCKS as $key=>$label) {
            $defaults[$key] = true;
        }
        $value = json_decode((string)get_config('theme_truelearners','home_layout'), true);
        if (!is_array($value) || !isset(self::PRESETS[$value['preset'] ?? '']) || !is_array($value['order'] ?? null)) {
            return $defaults;
        }
        $value['order'] = array_values(array_unique(array_merge(array_intersect($value['order'], $defaults['order']), $defaults['order'])));
        return array_intersect_key($value, $defaults) + $defaults;
    }

    public static function merge(array $base, array $mine, array $current): ?array {
        foreach ($base as $field=>$old) {
            if ($mine[$field] === $old) {
                continue;
            }
            if ($current[$field] !== $old && $current[$field] !== $mine[$field]) {
                return null;
            }
            $current[$field] = $mine[$field];
        }
        return $current;
    }

    public static function output(): array {
        $layout = self::get();
        return ['preset'=>$layout['preset'], 'homeblocks'=>array_values(array_map(fn($id)=>[$id=>true],
            array_filter($layout['order'], fn($id)=>$layout[$id])))];
    }
}
