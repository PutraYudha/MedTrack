<?php
declare(strict_types=1);

return static function (callable $assert): void {
    $_SESSION = [];
    $token = csrf_token();
    $_POST = ['_csrf' => $token];
    $assert(csrf_is_valid(), 'Accepts a matching CSRF token.');
    $_POST = ['_csrf' => 'invalid'];
    $assert(!csrf_is_valid(), 'Rejects a mismatched CSRF token.');
};
