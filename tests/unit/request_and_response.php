<?php
declare(strict_types=1);

return static function (callable $assert): void {
    $oldServer = $_SERVER;
    $oldGet = $_GET;
    $oldPost = $_POST;
    $_SERVER = ['REQUEST_METHOD' => 'GET', 'REQUEST_URI' => '/health?verbose=1', 'REMOTE_ADDR' => '192.0.2.25', 'HTTPS' => 'on'];
    $_GET = ['verbose' => '1'];
    $_POST = [];
    $request = \MedTrack\Core\Request::current();
    $assert($request->method() === 'GET' && $request->path() === '/health', 'Reads method and path through the request wrapper.');
    $assert($request->query('verbose') === '1' && $request->clientIp() === '192.0.2.25', 'Reads query and valid client address.');
    $assert($request->isHttps(), 'Detects HTTPS through the request wrapper.');
    $_SERVER = $oldServer;
    $_GET = $oldGet;
    $_POST = $oldPost;

    $safeCell = new ReflectionMethod(\MedTrack\Core\Response::class, 'safeSpreadsheetCell');
    $safeCell->setAccessible(true);
    $assert($safeCell->invoke(null, '=HYPERLINK("https://example.invalid")') === "'=HYPERLINK(\"https://example.invalid\")", 'Neutralizes spreadsheet formula cells in CSV output.');
    $assert($safeCell->invoke(null, 'Dosis pagi') === 'Dosis pagi', 'Preserves normal CSV text.');
};
