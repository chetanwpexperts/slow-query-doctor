<?php

namespace App\Services\SqlDoctor;

use Sentry\Event;

final class TelemetryPrivacy
{
    public static function scrub(Event $event): Event
    {
        foreach ($event->getExceptions() as $exception) {
            $exception->setValue('[redacted]');
        }

        if ($event->getMessage() !== null) {
            $event->setMessage('[redacted]');
        }

        $captureContent =
            config('sentry.data_collection.gen_ai.inputs') === true
            && config('sentry.data_collection.gen_ai.outputs') === true;

        $redactedKeys = [
            'gen_ai.system_instructions',
            'exception.message',
        ];

        if (!$captureContent) {
            $redactedKeys = array_merge($redactedKeys, [
                'gen_ai.input.messages',
                'gen_ai.output.messages',
                'gen_ai.tool.call.arguments',
                'gen_ai.tool.call.result',
            ]);
        }

        foreach ($event->getSpans() as $span) {
            foreach ($redactedKeys as $key) {
                if ($span->getData($key) !== null) {
                    $span->setData([$key => '[redacted]']);
                }
            }
        }

        return $event
            ->setRequest([])
            ->setExtra([])
            ->setBreadcrumb([])
            ->setUser(null);
    }
}
