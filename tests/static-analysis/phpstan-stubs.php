<?php

// PHPStan does not evaluate the conditional class declaration in
// system/database/DB.php, so provide the runtime alias for the analysis.
class CI_DB extends CI_DB_query_builder {
}

// Constants defined by the front controller or application configuration at
// runtime. Paths are only used as opaque strings during static analysis.
define('APPPATH', __DIR__.'/../../application/');
define('BASEPATH', __DIR__.'/../../system/');
define('SYSTEM_PATH', BASEPATH);
define('VIEWPATH', APPPATH.'views/');
define('FCPATH', __DIR__.'/../../');
define('SELF', 'index.php');
define('SYSDIR', 'system');
define('ENVIRONMENT', 'development');
define('UTF8_ENABLED', TRUE);
define('MB_ENABLED', TRUE);
define('ICONV_ENABLED', TRUE);

// Extension constants referenced by optional/legacy driver code.
define('MYSQL_CLIENT_COMPRESS', 32);
define('MYSQL_CLIENT_SSL', 2048);
define('MCRYPT_DEV_URANDOM', 1);
define('MCRYPT_RIJNDAEL_256', 'rijndael-256');
define('MCRYPT_MODE_ECB', 'ecb');
define('MCRYPT_MODE_CBC', 'cbc');
