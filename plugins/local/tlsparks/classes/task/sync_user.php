<?php
namespace local_tlsparks\task;
defined('MOODLE_INTERNAL') || die();
final class sync_user extends \core\task\adhoc_task {
 public function execute(){\local_tlsparks\local\awards::synchronize((int)$this->get_custom_data()->userid);}
}
