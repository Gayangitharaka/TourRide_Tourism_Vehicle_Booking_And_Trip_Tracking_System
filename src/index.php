<?php
// Prevent direct access to the src directory
header('HTTP/1.0 403 Forbidden');
echo '403 Forbidden: Direct access is not allowed.';
exit();
