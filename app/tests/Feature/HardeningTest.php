<?php

namespace Tests\Feature;

use App\Services\SqlDoctor\AiDiagnostic;
use App\Services\SqlDoctor\IndexComparison;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Sentry\Event;
use Sentry\ExceptionDataBag;
use Sentry\Options;
use Sentry\Tracing\Span;
use Tests\TestCase;

final class HardeningTest extends TestCase
{
    private const INPUT = ['sql' => IndexComparison::DEMO, 'use_ai' => true];

    public static function malformed(): array
    {
        return [['   '], ["\xff"], ['<script>bad()</script>'], ['![external](https://example.test/pixel)']];
    }

    #[DataProvider('malformed')]
    public function test_malformed_report_keeps_mysql_results(string $report): void
    {
        $this->mock(AiDiagnostic::class)->shouldReceive('analyze')->once()->andReturn($report);
        $this->postJson('/analyze', self::INPUT)->assertOk()
            ->assertSee('Verified index comparison')->assertSee('Showing deterministic results')
            ->assertDontSee('Gemini report')->assertDontSee('example.test');
    }

    public function test_timeout_is_private_and_releases_lock(): void
    {
        $mock = $this->mock(AiDiagnostic::class);
        $mock->shouldReceive('analyze')->once()->andThrow(new ConnectionException('timeout private-value'));
        $mock->shouldReceive('analyze')->once()->andReturn('Recovered');
        $this->postJson('/analyze', self::INPUT)->assertOk()
            ->assertSee('Showing deterministic results')->assertDontSee('private-value');
        $this->postJson('/analyze', self::INPUT)->assertOk()->assertSee('Recovered');
    }

    public function test_unconfigured_gemini_preserves_evidence(): void
    {
        config(['ai.providers.gemini.key' => null]);
        $this->postJson('/analyze', self::INPUT)->assertOk()
            ->assertSee('Verified index comparison')->assertSee('Check the API key');
    }

    public function test_csrf_is_required_outside_test_mode(): void
    {
        $this->app['env'] = 'local';
        $this->postJson('/analyze', self::INPUT)->assertStatus(419);
    }

    public function test_sixth_ajax_request_is_throttled(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/analyze', ['sql' => 'DELETE FROM orders'])->assertUnprocessable();
        }
        $this->postJson('/analyze', self::INPUT)->assertTooManyRequests()->assertHeader('Retry-After');
    }

    public function test_demo_reader_has_only_select_and_preserves_fixture(): void
    {
        $db = DB::connection('doctor');
        foreach ($db->select('SHOW GRANTS') as $grant) {
            $this->assertMatchesRegularExpression('/^GRANT (USAGE|SELECT) ON /', current((array) $grant));
        }
        $this->postJson('/analyze', ['sql' => IndexComparison::DEMO])->assertOk();
        $this->assertSame(100000, $db->table('orders')->count());
        $index = $db->select("SHOW INDEX FROM orders WHERE Key_name = 'idx_orders_customer_status_date'");
        $this->assertSame(['customer_id', 'status', 'order_date'], array_column($index, 'Column_name'));
        $this->assertSame(['NO', 'NO', 'NO'], array_column($index, 'Visible'));
    }

    public function test_sentry_filters_success_and_exception_payloads_before_transport(): void
    {
        $options = new Options(array_intersect_key(config('sentry'), array_flip([
            'data_collection', 'send_default_pii', 'before_send', 'before_send_transaction',
        ])));
        $secret = "SELECT * FROM orders WHERE status = 'private-value'";
        $span = (new Span)->setOp('gen_ai.execute_tool')->setData([
            'gen_ai.tool.name' => 'RunExplain',
            'gen_ai.tool.call.arguments' => $secret,
            'gen_ai.tool.call.result' => $secret,
            'gen_ai.input.messages' => $secret,
            'gen_ai.output.messages' => $secret,
        ]);
        $transaction = Event::createTransaction()->setSpans([$span])->setRequest(['data' => $secret]);
        $sent = ($options->getBeforeSendTransactionCallback())($transaction);
        $this->assertSame('RunExplain', $sent->getSpans()[0]->getData('gen_ai.tool.name'));
        $this->assertStringNotContainsString('private-value', json_encode($sent->getSpans()[0]->getData()));
        $this->assertSame([], $sent->getRequest());

        $error = Event::createEvent()->setMessage($secret, [$secret], $secret)
            ->setExtra(['sql' => $secret])->setExceptions([new ExceptionDataBag(new \RuntimeException($secret))]);
        $sent = ($options->getBeforeSendCallback())($error);
        $this->assertSame('[redacted]', $sent->getExceptions()[0]->getValue());
        $this->assertSame('[redacted]', $sent->getMessage());
        $this->assertEmpty($sent->getMessageParams());
        $this->assertEmpty($sent->getMessageFormatted());
        $this->assertEmpty($sent->getExtra());
    }
}
