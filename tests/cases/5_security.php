<?php
area('Accounts and access');

$accounts = [
    'customer' => make_customer(), 'admin' => make_user('TRANSPORT_OFFICER'),
    'driver' => make_driver(), 'maintenance' => make_user('MAINTENANCE_OFFICER'),
];
test('Pages for every role send a visitor who is not signed in to login', function () use ($accounts) {
    foreach (array_keys($accounts) as $folder) {
        same('/login.php', (new Browser())->open("/$folder/dashboard.php")['to'], $folder);
    }
});
test('Each role opens its own dashboard and is turned away from the other three', function () use ($accounts) {
    foreach ($accounts as $own => $account) {
        $browser = new Browser();
        same("/$own/dashboard.php", $browser->login($account['email'])['to'], "$own login");
        foreach (array_keys($accounts) as $folder) {
            $page = $browser->open("/$folder/dashboard.php");
            same($folder === $own ? [200, ''] : [302, "/$own/dashboard.php"], [$page['status'], $page['to']], "$own opening $folder");
        }
    }
});
test('A wrong password is refused', fn () => same('/login.php', (new Browser())->login($accounts['customer']['email'], 'Wrong!Pass1')['to']));
test('An inactive account cannot sign in', function () {
    $user = make_customer();
    (new User())->updateAccountStatus($user['user_id'], 'INACTIVE');
    same('/login.php', (new Browser())->login($user['email'])['to']);
});
test('SQL in a login name finds no account', fn () => same(null, (new User())->findByEmail("' OR '1'='1")));
test('A customer cannot open another customer\'s booking or location', function () use ($accounts) {
    $trip = make_trip();
    $browser = new Browser();
    $browser->login($accounts['customer']['email']);
    same(302, $browser->open('/customer/booking.php?id=' . $trip['booking_id'])['status']);
    same(404, $browser->open('/customer/tracking-point.php?id=' . $trip['booking_id'])['status']);
});
test('An officer action without a CSRF token changes nothing', function () use ($accounts) {
    $id = make_booking();
    $browser = new Browser();
    $browser->login($accounts['admin']['email']);
    $browser->open("/admin/booking.php?id=$id", ['action' => 'reject']);
    same('PENDING', booking_status($id));
    $browser->open("/admin/booking.php?id=$id", ['action' => 'reject', 'csrf_token' => $browser->token("/admin/booking.php?id=$id")]);
    same('REJECTED', booking_status($id), 'with a token');
});

test('Asking for a reset never gives the link to the visitor', function () {
    $user = make_customer();
    $folder = dirname(__DIR__, 2) . '/storage/mail/*.txt';
    $before = glob($folder);
    $ask = function (string $email): array {
        $browser = new Browser();

        return $browser->open('/forgot-password.php', ['csrf_token' => $browser->token('/forgot-password.php'), 'identity' => $email]);
    };
    try {
        $known = $ask($user['email']);
        $unknown = $ask('nobody@example.com');
        same([200, ''], [$known['status'], $known['to']]);
        lacks('token=', $known['body']);
        contains('If an account matches', $known['body']);
        contains('If an account matches', $unknown['body']);
        same(1, (int) scalar('SELECT COUNT(*) FROM password_resets WHERE user_id = ?', [$user['user_id']]));
    } finally {
        array_map('unlink', array_diff(glob($folder), $before));
    }
});
test('A reset link works once', function () {
    $user = make_customer();
    $users = new User();
    $token = $users->issuePasswordReset($user['email'])['token'];
    same(0, (int) scalar('SELECT COUNT(*) FROM password_resets WHERE token_hash = ?', [$token]), 'tokens stored unhashed');
    contains('at least 8', $users->resetPassword($token, 'short'));
    same(null, $users->resetPassword($token, 'Changed!Pass9'));
    same(true, $users->verifyPassword('Changed!Pass9', $users->passwordHash($user['user_id'])));
    contains('no longer valid', $users->resetPassword($token, 'Another!Pass9'));
});
test('A reset link stops working after 30 minutes', function () {
    $user = make_customer();
    $users = new User();
    $token = $users->issuePasswordReset($user['email'])['token'];
    $age = fn (int $minutes) => getDB()->prepare('UPDATE password_resets SET expires_at = expires_at - INTERVAL ? MINUTE WHERE user_id = ?')->execute([$minutes, $user['user_id']]);
    $age(29);
    same(true, $users->resetTokenValid($token), 'after 29 minutes');
    $age(2);
    same(false, $users->resetTokenValid($token), 'after 31 minutes');
    contains('no longer valid', $users->resetPassword($token, 'Changed!Pass9'));
});
test('Deactivating an account ends its open session, on pages and on live tracking', function () {
    $user = make_driver();
    $browser = new Browser();
    $browser->login($user['email']);
    same(200, $browser->open('/driver/dashboard.php')['status']);
    (new User())->updateAccountStatus($user['user_id'], 'INACTIVE');
    same('/login.php', $browser->open('/driver/dashboard.php')['to']);
    same(401, $browser->open('/driver/location-update.php', [])['status']);
    (new User())->updateAccountStatus($user['user_id'], 'ACTIVE');
    same('/login.php', $browser->open('/driver/dashboard.php')['to'], 'the old session after reactivation');
    same('/driver/dashboard.php', $browser->login($user['email'])['to'], 'signing in again');
});
