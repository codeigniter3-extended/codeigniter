###############################
Upgrading from 3.1.14 to 3.1.15
###############################

Before performing an update you should take your site offline by
replacing the index.php file with a static one.

Step 1: Update your CodeIgniter files
=====================================

Replace all files and directories in your *system/* directory.

.. note:: If you have any custom developed files in these directories,
	please make copies of them first.

No configuration files require updates in this release.
The bug fixes affect only files inside *system/*.

HTML error pages
================

:doc:`Error Handling <../general/errors>` now HTML-escapes error headings and
messages before displaying them in web error pages. Pass plain text to
``show_error()``; if you intentionally include HTML markup in a custom error
message or custom error view, escape or format it after receiving the message.

Query Builder ``get()`` limit behavior
======================================

:doc:`Query Builder <../database/query_builder>` method ``get()`` now applies
an explicitly passed limit of ``0`` in the same way as ``limit(0)``, so
``$this->db->get('table', 0)`` returns no rows instead of all rows. Omit the
limit or pass ``NULL`` to retrieve all rows.

SQLSRV decimal and money values
===============================

The :doc:`Database Driver <../database/db_driver_reference>` ``sqlsrv`` and
``pdo/sqlsrv`` drivers now enable the SQLSRV ``FormatDecimals`` connection
option and the ``PDO::SQLSRV_ATTR_FORMAT_DECIMALS`` attribute when Microsoft
Drivers for PHP for SQL Server 5.6.0 or newer is installed. Fetched ``DECIMAL``
and ``MONEY`` values smaller than 1 are now returned with a leading zero (for
example, ``0.50`` instead of ``.50``). Older SQLSRV versions are unaffected.
