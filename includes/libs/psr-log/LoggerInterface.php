<?php

/**
 * Minimal Psr\Log\LoggerInterface stub.
 * PHPMailer only type-checks against this interface (instanceof) when a
 * custom logger object is passed as Debugoutput; it is optional and not
 * required for normal SMTP/mail sending. This stub exists purely so static
 * analysis tools (e.g. intelephense) can resolve the type, matching the
 * real psr/log package: https://github.com/php-fig/log
 */

namespace Psr\Log;

interface LoggerInterface
{
    public function emergency($message, array $context = []);

    public function alert($message, array $context = []);

    public function critical($message, array $context = []);

    public function error($message, array $context = []);

    public function warning($message, array $context = []);

    public function notice($message, array $context = []);

    public function info($message, array $context = []);

    public function debug($message, array $context = []);

    public function log($level, $message, array $context = []);
}
