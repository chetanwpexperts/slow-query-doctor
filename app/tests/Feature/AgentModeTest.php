<?php

namespace Tests\Feature;

use App\Ai\Agents\SlowQueryDoctor;
use App\Ai\Agents\SlowQueryDoctorV2;
use App\Services\SqlDoctor\AiDiagnostic;
use App\Services\SqlDoctor\IndexComparison;
use Tests\TestCase;

final class AgentModeTest extends TestCase
{
    public function test_v1_selects_original_agent(): void
    {
        config(['sqldoctor.agent_mode' => 'v1']);

        $service = new AiDiagnostic();

        $this->assertSame('v1', $service->mode());
        $this->assertInstanceOf(
            SlowQueryDoctor::class,
            $service->agent()
        );
    }

    public function test_v2_selects_new_agent(): void
    {
        config(['sqldoctor.agent_mode' => 'v2']);

        $service = new AiDiagnostic();

        $this->assertSame('v2', $service->mode());
        $this->assertInstanceOf(
            SlowQueryDoctorV2::class,
            $service->agent()
        );
    }

    public function test_invalid_mode_falls_back_to_v1(): void
    {
        config(['sqldoctor.agent_mode' => 'invalid']);

        $this->assertSame(
            'v1',
            (new AiDiagnostic())->mode()
        );
    }

    public function test_v1_prompt_remains_unchanged(): void
    {
        config(['sqldoctor.agent_mode' => 'v1']);

        $sql = IndexComparison::DEMO;

        $expected = "Analyze this SQL using diagnostic tools. "
            . "Preserve the original query exactly. "
            . "Report only verified evidence.\n"
            . $sql;

        $this->assertSame(
            $expected,
            (new AiDiagnostic())->buildPrompt($sql)
        );
    }

    public function test_v2_prompt_contains_real_evidence(): void
    {
        config(['sqldoctor.agent_mode' => 'v2']);

        $prompt = (new AiDiagnostic())
            ->buildPrompt(IndexComparison::DEMO);

        $parts = explode(
            "\n\nDETERMINISTIC EVIDENCE JSON:\n",
            $prompt,
            2
        );

        $this->assertCount(2, $parts);

        $evidence = json_decode(
            $parts[1],
            true,
            512,
            JSON_THROW_ON_ERROR
        );

        $this->assertSame('success', $evidence['status']);
        $this->assertNotEmpty($evidence['execution_plan']);
        $this->assertNotEmpty($evidence['diagnostic_rules']);

        $this->assertSame(
            'verified_index_used',
            $evidence['index_verification']['verification_status']
        );

        $this->assertFalse(
            $evidence['actual_execution_time_measured']
        );

        $this->assertFalse(
            $evidence['database_modified']
        );
    }

    public function test_v2_reuses_supplied_evidence(): void
    {
        config(['sqldoctor.agent_mode' => 'v2']);

        $evidence = [
            'status' => 'success',
            'execution_plan' => [['rows' => 123]],
            'diagnostic_rules' => [],
            'index_verification' => [
                'verification_status' => 'not_verified',
            ],
        ];

        $prompt = (new AiDiagnostic())->buildPrompt(
            IndexComparison::DEMO,
            $evidence
        );

        $parts = explode(
            "\n\nDETERMINISTIC EVIDENCE JSON:\n",
            $prompt,
            2
        );

        $this->assertCount(2, $parts);

        $this->assertSame(
            $evidence,
            json_decode($parts[1], true, 512, JSON_THROW_ON_ERROR)
        );
    }
}
