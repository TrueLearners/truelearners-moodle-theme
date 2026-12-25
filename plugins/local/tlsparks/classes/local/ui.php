<?php
namespace local_tlsparks\local;
defined('MOODLE_INTERNAL') || die();
final class ui {
 public static function prepare(): void {global $PAGE;$PAGE->requires->css(new \moodle_url('/local/tlsparks/assets/widgets.css'));$PAGE->requires->js(new \moodle_url('/local/tlsparks/assets/widgets.js'));}
 public static function mount(string $kind,array $props): string {
  return \html_writer::div('','',['data-sparks-ui'=>$kind,'data-props'=>json_encode($props,JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_THROW_ON_ERROR)]);
 }
}
