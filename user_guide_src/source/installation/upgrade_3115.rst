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
The bug fixes affect only the :doc:`Database Utility <../database/utilities>`
and :doc:`XML-RPC Library <../libraries/xmlrpc>` files inside *system/*.
