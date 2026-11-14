<?php
/**
 * Root-level database config (for backward compatibility)
 * Delegates to the src/config/database.php implementation
 */
require_once __DIR__ . '/../src/config/database.php'; // __DIR__ = project/config, so ../src = project/src
