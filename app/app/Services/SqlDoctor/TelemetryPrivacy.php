<?php

namespace App\Services\SqlDoctor;

use Sentry\Event;

final class TelemetryPrivacy
{
    public static function scrub(Event $event): Event
    {
        // QueryException and provider messages can embed SQL and response bodies
        // independently of the SDK's request and GenAI collection settings.
        foreach ($event->getExceptions() as $exception) {
            $exception->setValue('[redacted]');
        }
        if ($event->getMessage() !== null) {
            $event->setMessage('[redacted]');
        }

        foreach ($event->getSpans() as $span) {
            foreach (['gen_ai.input.messages', 'gen_ai.output.messages', 'gen_ai.system_instructions',
                'gen_ai.tool.call.arguments', 'gen_ai.tool.call.result', 'exception.message'] as $key) {
                if ($span->getData($key) !== null) {
                    $span->setData([$key => '[redacted]']);
                }
            }
        }

        return $event->setRequest([])->setExtra([])->setBreadcrumb([])->setUser(null);
    }
}
