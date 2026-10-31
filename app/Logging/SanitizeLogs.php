<?php

namespace App\Logging;

use App\Services\AuditService;
use Illuminate\Log\Logger;
use Monolog\LogRecord;

class SanitizeLogs
{
    public function __invoke(Logger $logger): void
    {
        $logger->pushProcessor(function (LogRecord $record): LogRecord {
            $context = $record->context;
            if (isset($context['exception'])) {
                $context['exception_type'] = is_object($context['exception']) ? $context['exception']::class : 'exception';
                unset($context['exception']);
            }
            $message = preg_replace('/https?:\/\/[^\s]+[?][^\s]+/i', '[URL REDACTED]', $record->message);
            if (str_contains($message, 'SQLSTATE') || preg_match('/password|authorization|recovery.code|totp.secret|bearer /i', $message)) {
                $message = 'Sensitive operation failed; use request_id for investigation.';
            }

            return $record->with(message: $message, context: app(AuditService::class)->sanitize($context));
        });
    }
}
