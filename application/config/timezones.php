<?php defined('BASEPATH') OR exit('No direct script access allowed');

/*
|--------------------------------------------------------------------------
| Available Timezones
|--------------------------------------------------------------------------
|
| Timezone identifiers used by the application (e.g. as a source for the
| admin settings "timezone" select and for `time_reference` values).
|
*/

$config['timezones'] = DateTimeZone::listIdentifiers();
