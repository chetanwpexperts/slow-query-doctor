<?php

namespace Tests\Feature;

use App\Services\SqlDoctor\TelemetryPrivacy;
use Sentry\Event;
use Sentry\ExceptionDataBag;
use Sentry\Tracing\Span;
use Tests\TestCase;

final class TelemetryCaptureTest extends TestCase
{
    private const CONTENT_KEYS = [
        'gen_ai.input.messages',
        'gen_ai.output.messages',
        'gen_ai.tool.call.arguments',
        'gen_ai.tool.call.result',
    ];

    private function sampleEvent(): Event
    {
        $data = array_fill_keys(
            self::CONTENT_KEYS,
            'synthetic-demo-value'
        );

        $data['gen_ai.system_instructions'] = 'private-system';
        $data['exception.message'] = 'private-error';
        $data['gen_ai.tool.name'] = 'GetSchemaCompact';

        $span = (new Span)
            ->setOp('gen_ai.execute_tool')
            ->setData($data);

        return Event::createTransaction()
            ->setSpans([$span])
            ->setRequest(['data' => 'private-request'])
            ->setExtra(['secret' => 'private-extra']);
    }

    public function test_capture_disabled_redacts_ai_content(): void
    {
        config([
            'sentry.data_collection.gen_ai.inputs' => false,
            'sentry.data_collection.gen_ai.outputs' => false,
        ]);

        $event = TelemetryPrivacy::scrub(
            $this->sampleEvent()
        );

        $span = $event->getSpans()[0];

        foreach (self::CONTENT_KEYS as $key) {
            $this->assertSame(
                '[redacted]',
                $span->getData($key)
            );
        }

        $this->assertSame(
            'GetSchemaCompact',
            $span->getData('gen_ai.tool.name')
        );
    }

    public function test_capture_enabled_preserves_only_allowed_content(): void
    {
        config([
            'sentry.data_collection.gen_ai.inputs' => true,
            'sentry.data_collection.gen_ai.outputs' => true,
        ]);

        $event = TelemetryPrivacy::scrub(
            $this->sampleEvent()
        );

        $span = $event->getSpans()[0];

        foreach (self::CONTENT_KEYS as $key) {
            $this->assertSame(
                'synthetic-demo-value',
                $span->getData($key)
            );
        }

        $this->assertSame(
            '[redacted]',
            $span->getData('gen_ai.system_instructions')
        );

        $this->assertSame(
            '[redacted]',
            $span->getData('exception.message')
        );

        $this->assertEmpty($event->getRequest());
        $this->assertEmpty($event->getExtra());
        $this->assertNull($event->getUser());
    }

    public function test_exceptions_remain_redacted_when_capture_enabled(): void
    {
        config([
            'sentry.data_collection.gen_ai.inputs' => true,
            'sentry.data_collection.gen_ai.outputs' => true,
        ]);

        $event = Event::createEvent()
            ->setMessage('private-message')
            ->setExceptions([
                new ExceptionDataBag(
                    new \RuntimeException('private-exception')
                ),
            ]);

        $event = TelemetryPrivacy::scrub($event);

        $this->assertSame(
            '[redacted]',
            $event->getMessage()
        );

        $this->assertSame(
            '[redacted]',
            $event->getExceptions()[0]->getValue()
        );
    }

    public function test_partial_capture_configuration_fails_closed(): void
    {
        config([
            'sentry.data_collection.gen_ai.inputs' => true,
            'sentry.data_collection.gen_ai.outputs' => false,
        ]);

        $event = TelemetryPrivacy::scrub(
            $this->sampleEvent()
        );

        foreach (self::CONTENT_KEYS as $key) {
            $this->assertSame(
                '[redacted]',
                $event->getSpans()[0]->getData($key)
            );
        }
    }
}
