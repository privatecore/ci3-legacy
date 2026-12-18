<?php /** PHPUnit bootstrap for the example unit tests of application/* code (no DB required). */

define('BASEPATH', realpath(__DIR__.'/../system/core/').DIRECTORY_SEPARATOR);
define('APPPATH', realpath(__DIR__.'/../application/').DIRECTORY_SEPARATOR);
define('FCPATH', realpath(__DIR__.'/../').DIRECTORY_SEPARATOR);

// ENVIRONMENT is read by system/helpers/text_helper.php (convert_accented_characters);
// application/config/testing/ does not exist and the file_exists() guard makes that safe,
// but the constant itself must be defined or PHP 8 fatals. UTF8_ENABLED is read by
// url_title(); TRUE matches the UTF-8 charset the app runs under.
define('ENVIRONMENT', 'testing');
define('UTF8_ENABLED', TRUE);

// Deterministic date-helper assertions.
date_default_timezone_set('UTC');

// pure helpers used by helper function tests
require_once APPPATH.'helpers/MY_array_helper.php';
require_once APPPATH.'helpers/MY_string_helper.php';
require_once APPPATH.'helpers/MY_path_helper.php';
require_once APPPATH.'helpers/MY_url_helper.php';
require_once APPPATH.'helpers/MY_date_helper.php';

// Stock CI3 helpers only define functions here (no side effects); url_alias() needs
// url_title() from url_helper.php and convert_accented_characters() from text_helper.php.
// BASEPATH points at system/core/, so the helpers dir is a sibling of that.
require_once dirname(BASEPATH).DIRECTORY_SEPARATOR.'helpers/url_helper.php';
require_once dirname(BASEPATH).DIRECTORY_SEPARATOR.'helpers/text_helper.php';

// Minimal CI stub so the model class files can be loaded without a CodeIgniter
// runtime: no DB connection is made at class-definition time; the tests create
// instances without the constructor and inject only the state they exercise.
if ( ! class_exists('CI_Model', FALSE))
{
	class Offline_CI_Model_Stub {}
	class_alias('Offline_CI_Model_Stub', 'CI_Model');
}

require_once APPPATH.'core/MY_Model.php';
require_once APPPATH.'models/User_model.php';

// Acl has no parent class and the tested methods are pure array logic over
// injected state; tests create it without the constructor (no session runtime)
require_once APPPATH.'libraries/Acl.php';
