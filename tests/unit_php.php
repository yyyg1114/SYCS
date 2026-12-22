<?php
require_once __DIR__ . '/../backend/RetryHandler.php';
require_once __DIR__ . '/../backend/helpers.php';

$failures = 0;
function checkUnit($condition, $name) {
    global $failures;
    if (!$condition) {
        fwrite(STDERR, "FAIL: $name\n");
        $failures++;
    }
}

checkUnit(RetryHandler::execute(fn() => 0, 0, 0) === 0, 'zero is a successful result');
$attempts = 0;
$result = RetryHandler::execute(function () use (&$attempts) {
    return ++$attempts < 3 ? false : 'done';
}, 2, 0);
checkUnit($result === 'done' && $attempts === 3, 'retry until success');
$exception = new RuntimeException('expected');
try {
    RetryHandler::execute(function () use ($exception) { throw $exception; }, 0, 0);
    checkUnit(false, 'exhausted retries throw');
} catch (RuntimeException $caught) {
    checkUnit($caught === $exception, 'last exception is preserved');
}
checkUnit(get_http_status_code_from_headers(['HTTP/1.1 201 Created']) === 201, 'parse status');
checkUnit(get_http_status_code_from_headers([]) === null, 'empty headers');
checkUnit(get_http_status_code_from_headers(['invalid']) === null, 'malformed status');
if ($failures) exit(1);
echo "PHP unit tests passed\n";
