##############################
Upgrading from 3.1.13 to 3.1.14
##############################

Before performing an update you should take your site offline by
replacing the index.php file with a static one.

Step 1: Update your CodeIgniter files
=====================================

Replace all files and directories in your *system/* directory.

.. note:: If you have any custom developed files in these directories,
	please make copies of them first.

Step 2: Replace config/user_agents.php
======================================

This config file has received an update to add Vivaldi browser
detection. Please copy it to *application/config/user_agents.php*.

Step 3: Check get_dir_file_info() results
=========================================

The :doc:`File Helper <../helpers/file_helper>` function
:php:func:`get_dir_file_info()` now returns a numerically indexed array
instead of an array keyed by filename, avoiding collisions when two files
have the same name. Each item contains the file information and a
``relative_path`` key. Update any code that accessed entries by filename
key directly.

Step 4: Check Output Library _display() calls
=============================================

The default value of the ``$output`` parameter of
:doc:`Output Library <../libraries/output>` method ``_display()`` changed
from an empty string to ``NULL``. Calling ``_display()`` without an
argument (or with ``NULL``) still displays the final output, but passing
an empty string now explicitly overrides the output with an empty string.
If you called ``_display('')`` to display the final output, omit the
argument or pass ``NULL`` instead.

Step 5: Check URI handling for CLI requests
===========================================

When running from the CLI, the :doc:`URI Library <../libraries/uri>` now
ignores the ``$config['url_suffix']`` and ``$config['permitted_uri_chars']``
settings. Review your CLI code if it relied on either setting.

Step 6: Check table captions after clear()
==========================================

:doc:`Table Library <../libraries/table>` method ``clear()`` now also
resets the table caption. If you reuse a caption across tables, call
``set_caption()`` again after ``clear()``.

Step 7: Check ZIP archives built with read_dir()
================================================

:doc:`Zip Library <../libraries/zip>` method ``read_dir()`` now includes
hidden (dot-prefixed) files. If you do not want these files in your
archives, remove them from the source directory before calling
``read_dir()``.

Step 8: Verify models extend CI_Model
=====================================

:doc:`Loader <../libraries/loader>` method ``model()`` now always checks
that the loaded class extends ``CI_Model``, including when the class was
already loaded, and throws a ``RuntimeException`` otherwise. Make sure all
models extend ``CI_Model``.

Step 9: Check database date/time defaults and identifier escaping
=================================================================

In :doc:`Database Forge <../database/forge>`, default values for date/time
fields that contain ``date`` or ``time`` (such as ``CURRENT_TIMESTAMP``)
are now used as-is instead of being quoted. Other field types and values
continue to be escaped normally.

The :doc:`Database Driver <../database/db_driver_reference>` method
``escape_identifiers()`` now accepts a ``$split`` parameter, and
:doc:`Query Builder <../database/query_builder>` now allows dots in aliases
(for example ``field AS alias.name``).

Step 10: Other changes
======================

-  Added a ``$samesite`` parameter to Cookie Helper function
   :php:func:`set_cookie()`.
-  Added ``CI_Cache::get_loaded_driver()`` to the
   :doc:`Caching Driver <../libraries/caching>`.
-  Added :php:func:`ordinal_format()` to the
   :doc:`Inflector Helper <../helpers/inflector_helper>`.
-  Added the ``valid_mac`` rule to the
   :doc:`Form Validation Library <../libraries/form_validation>`.
-  Added support for ``charset``, ``http-equiv``, ``name`` and ``property``
   types to the :doc:`HTML Helper <../helpers/html_helper>` function
   :php:func:`meta()`.
-  Added HTTP status codes 103, 207, 308, 421 and 451 to
   :php:func:`set_status_header()`.
-  Redis cache and session timeout defaults are now floats (``0.0``).
