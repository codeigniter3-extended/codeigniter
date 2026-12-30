<?php
defined('BASEPATH') OR exit('No direct script access allowed');
?>

<div style="border:1px solid #990000;padding-left:20px;margin:0 0 10px 0;">

<h4>An uncaught Exception was encountered</h4>

<p>Type: <?php echo html_escape(get_class($exception)); ?></p>
<p>Message: <?php echo html_escape((string) $message); ?></p>
<p>Filename: <?php echo html_escape((string) $exception->getFile()); ?></p>
<p>Line Number: <?php echo html_escape((string) $exception->getLine()); ?></p>

<?php if (defined('SHOW_DEBUG_BACKTRACE') && SHOW_DEBUG_BACKTRACE === TRUE): ?>

	<p>Backtrace:</p>
	<?php foreach ($exception->getTrace() as $error): ?>

		<?php if (isset($error['file']) && strpos($error['file'], realpath(BASEPATH)) !== 0): ?>

			<p style="margin-left:10px">
			File: <?php echo html_escape((string) $error['file']); ?><br />
			Line: <?php echo html_escape(isset($error['line']) ? (string) $error['line'] : ''); ?><br />
			Function: <?php echo html_escape(isset($error['function']) ? (string) $error['function'] : ''); ?>
			</p>
		<?php endif ?>

	<?php endforeach ?>

<?php endif ?>

</div>
