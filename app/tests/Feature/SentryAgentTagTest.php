<?php

namespace Tests\Feature;

use Sentry\SentrySdk;
use Sentry\Tracing\TransactionContext;
use Tests\TestCase;

final class SentryAgentTagTest extends TestCase
{
    public function test_transaction_supports_agent_mode_tags(): void
    {
        $context = new TransactionContext();

        $context->setName('test.agent');
        $context->setOp('benchmark.agent');

        $transaction = \Sentry\startTransaction($context);

        $hub = SentrySdk::getCurrentHub();
        $previous = $hub->getSpan();

        try {
            $hub->setSpan($transaction);

            $transaction->setTags([
                'agent_mode' => 'v2',
            ]);

            $this->assertSame(
                'v2',
                $transaction->getTags()['agent_mode']
            );

            $span = $hub->getSpan();

            $this->assertNotNull($span);

            $span->setTags([
                'agent_mode' => 'v1',
            ]);

            $this->assertSame(
                'v1',
                $span->getTags()['agent_mode']
            );

        } finally {
            $transaction->finish();
            $hub->setSpan($previous);
        }
    }
}
