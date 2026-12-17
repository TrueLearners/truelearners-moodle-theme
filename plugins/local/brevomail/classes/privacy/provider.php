<?php
namespace local_brevomail\privacy;
defined('MOODLE_INTERNAL') || die();
final class provider implements \core_privacy\local\metadata\provider {
 public static function get_metadata(\core_privacy\local\metadata\collection $collection):\core_privacy\local\metadata\collection {
  return $collection->add_external_location_link('brevo',['email'=>'privacy:email'],'privacy:metadata');
 }
}
