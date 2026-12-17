<?php
// TrueLearners for Moodle. Copyright 2026 TrueLearners.
// SPDX-License-Identifier: GPL-3.0-or-later

namespace theme_truelearners;
use theme_truelearners\local\pages;

defined('MOODLE_INTERNAL') || die();

/** @covers \theme_truelearners\local\pages */
final class pages_test extends \advanced_testcase {
    public function test_access_and_validation(): void {
        $this->resetAfterTest();
        $row = ['title' => 'News', 'slug' => 'news', 'access' => 'public', 'listed' => true,
            'blocks' => [['heading' => 'Updates', 'text' => 'Class news', 'label' => 'Read', 'link' => '/course/index.php']]];
        $this->assertSame(['news' => $row], pages::parse(json_encode([$row])));
        $this->assertNull(pages::parse(json_encode([$row, $row])));
        $this->assertNull(pages::parse('['));
        $this->assertNull(pages::parse(str_repeat(' ', 50000) . '[]'));
        foreach (['draft', 'members', 'public'] as $access) {
            $row['access'] = $access;
            set_config('tlpages', json_encode([$row]), 'theme_truelearners');
            $this->assertCount($access === 'public' ? 1 : 0, pages::links());
        }
        foreach (['//example.org', 'javascript:void(0)', '/\example.org', 'data:text/plain,sample'] as $link) {
            $row['blocks'][0]['link'] = $link;
            $this->assertNull(pages::parse(json_encode([$row])));
        }
    }
}
