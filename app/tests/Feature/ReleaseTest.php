<?php

namespace Tests\Feature;

use App\Ai\Tools\SuggestFix;
use App\Services\SqlDoctor\AiDiagnostic;
use App\Services\SqlDoctor\IndexComparison;
use App\Services\SqlDoctor\QueryValidator;
use App\Services\SqlDoctor\ReportMarkdown;
use Illuminate\Support\Facades\DB;
use Laravel\Ai\Tools\Request;
use Tests\TestCase;

final class ReleaseTest extends TestCase
{
    private const MULTILINE = "select * FROM orders\r\nWHERE customer_id=100\n AND status = 'completed'\nORDER BY order_date DESC;";

    public function test_normalization_only_changes_spacing_outside_literals(): void
    {
        $sql = " SELECT  name\nFROM customers WHERE city = ' New  York ' AND name LIKE 'A   B%';";
        $this->assertSame(
            "SELECT name FROM customers WHERE city = ' New  York ' AND name LIKE 'A   B%'",
            app(QueryValidator::class)->validate($sql)
        );
        $this->assertSame('not_verified', app(IndexComparison::class)
            ->forQuery(str_replace('completed', 'Completed', self::MULTILINE))['verification_status']);
    }

    public function test_fetch_returns_multiline_comparison_and_restores_session(): void
    {
        $this->postJson('/analyze', ['sql' => self::MULTILINE])
            ->assertOk()->assertJsonStructure(['html'])
            ->assertSee('Verified index comparison')
            ->assertSee('existing invisible index')
            ->assertSee('estimated rows')
            ->assertDontSee('N/A');
        $this->assertStringContainsString('use_invisible_indexes=off',
            DB::connection('doctor')->selectOne('SELECT @@SESSION.optimizer_switch AS settings')->settings);
    }

    public function test_suggest_fix_uses_the_same_index_evidence(): void
    {
        $report = json_decode((new SuggestFix)->handle(new Request([
            'original' => self::MULTILINE, 'rewritten' => self::MULTILINE,
        ])), true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame('verified_index_used', $report['index_verification']['verification_status']);
        $this->assertFalse($report['semantic_equivalence_proven']);
    }

    public function test_fetch_rejects_invalid_input_without_redirect_or_echo(): void
    {
        foreach (['DELETE FROM orders', str_repeat('x', 4001)] as $query) {
            $this->postJson('/analyze', ['sql' => $query])
                ->assertUnprocessable()->assertJsonStructure(['message'])
                ->assertDontSee($query)->assertSessionMissing('_old_input.sql');
        }
    }

    public function test_database_errors_do_not_disclose_sql(): void
    {
        $this->postJson('/analyze', ['sql' => 'SELECT sensitive_column FROM orders'])
            ->assertStatus(503)->assertDontSee('sensitive_column')->assertDontSee('SQLSTATE');
    }

    public function test_ai_fragment_formats_markdown_without_active_content(): void
    {
        $this->mock(AiDiagnostic::class)->shouldReceive('analyze')->once()->andReturn(
            "## Evidence\n\n**Review** [link](javascript:alert) ![pixel](https://example.test/a)\n\n<script>alert(1)</script>\n\n```sql\nSELECT '<img onerror=x>'\n```"
        );
        $html = $this->postJson('/analyze', ['sql' => 'SELECT id FROM customers', 'use_ai' => true])
            ->assertOk()->json('html');
        $this->assertStringContainsString('<strong>Review</strong>', $html);
        $this->assertStringContainsString('&lt;img', $html);
        $this->assertDoesNotMatchRegularExpression('/<script|<img|javascript:|example\.test/i', $html);
        $this->assertStringNotContainsString('onclick', ReportMarkdown::render('<b onclick="x">Hi</b>'));
    }

    public function test_telemetry_excludes_payloads_while_retaining_agent_spans(): void
    {
        $this->assertFalse(config('sentry.send_default_pii'));
        $this->assertSame(['inputs' => false, 'outputs' => false], config('sentry.data_collection.gen_ai'));
        $this->assertSame([], config('sentry.data_collection.http_bodies'));
        $this->assertFalse(config('sentry.data_collection.database_query_data'));
        foreach (['sql_queries', 'sql_bindings', 'http_client_requests'] as $key) {
            $this->assertFalse(config("sentry.breadcrumbs.$key"));
            $this->assertFalse(config("sentry.tracing.$key"));
        }
        foreach (['gen_ai', 'gen_ai_chat', 'gen_ai_execute_tool', 'gen_ai_invoke_agent'] as $key) {
            $this->assertTrue(config("sentry.tracing.$key"));
        }
    }

    public function test_csp_permits_local_assets_without_inline_scripts(): void
    {
        $policy = $this->get('/')->headers->get('Content-Security-Policy');
        $this->assertStringContainsString("script-src 'self'", $policy);
        $this->assertStringNotContainsString('unsafe-inline', $policy);
    }
}
