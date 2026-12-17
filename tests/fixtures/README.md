# Moodle 4.5 test fixtures

`moodle405-validator.php` and `moodle405-installer.php` were retrieved from Moodle's `MOODLE_405_STABLE` branch on 2026-12-17, from `lib/classes/update/validator.php` and `admin/tool/installaddon/classes/installer.php`. Original Moodle copyright and GPL v3-or-later headers are retained. They are used unchanged to test native component detection and package validation; ZIP storage and deployment/database services are substituted in the harness. They are test dependencies only and are excluded from the installable plugin ZIP.

`moodle405-param.php` was retrieved from `lib/classes/param.php` in the same upstream branch on 2026-12-17. The OAuth harness calls its actual parameter cleaners; only the unrelated deprecation-notification dependency is substituted. This catches the PARAM_ALPHAEXT/S256 regression that the earlier raw-input harness missed. The file retains its original Moodle GPL header and is not included in the installable ZIP.
