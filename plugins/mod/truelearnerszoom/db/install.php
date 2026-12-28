<?php
function xmldb_truelearnerszoom_install(){if(!get_config('mod_truelearnerszoom','launchsecret'))set_config('launchsecret',bin2hex(random_bytes(32)),'mod_truelearnerszoom');}
