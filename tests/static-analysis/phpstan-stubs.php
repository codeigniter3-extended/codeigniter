<?php

// PHPStan does not evaluate the conditional class declaration in
// system/database/DB.php, so provide the runtime alias for the analysis.
class CI_DB extends CI_DB_query_builder {
}
