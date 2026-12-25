<?php
// A second officer in a separate process. Used by the simultaneous assignment test.
require_once __DIR__ . '/test_database.php';
require_once __DIR__ . '/../src/models/Booking.php';

echo (new Booking())->assign((int) $argv[1], (int) $argv[2], (int) $argv[3]) ?? 'ASSIGNED';
