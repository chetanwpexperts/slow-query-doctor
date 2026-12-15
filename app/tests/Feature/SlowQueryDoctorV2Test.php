<?php

namespace Tests\Feature;

use App\Ai\Agents\SlowQueryDoctor;
use App\Ai\Agents\SlowQueryDoctorV2;
use App\Ai\Tools\GetSchemaCompact;
use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Contracts\Conversational;
use Laravel\Ai\Contracts\HasTools;
use Tests\TestCase;

final class SlowQueryDoctorV2Test extends TestCase
{
    public function test_v2_agent_contracts(): void
    {
        $agent = new SlowQueryDoctorV2();

        $this->assertInstanceOf(Agent::class, $agent);
        $this->assertInstanceOf(Conversational::class, $agent);
        $this->assertInstanceOf(HasTools::class, $agent);
    }

    public function test_v2_has_only_one_compact_tool(): void
    {
        $tools = (new SlowQueryDoctorV2())->tools();

        $this->assertCount(1, $tools);

        $this->assertInstanceOf(
            GetSchemaCompact::class,
            $tools[0]
        );
    }

    public function test_v1_retains_four_tools(): void
    {
        $this->assertCount(
            4,
            (new SlowQueryDoctor())->tools()
        );
    }

    public function test_v2_preserves_report_structure(): void
    {
        $instructions = (string)
            (new SlowQueryDoctorV2())->instructions();

        foreach ([
            'Query Summary',
            'Root Cause',
            'Execution Plan Evidence',
            'Optimization Recommendations',
            'Suggested SQL',
            'Verified Before and After Estimates',
            'Limitations and Verification Status',
        ] as $section) {
            $this->assertStringContainsString(
                $section,
                $instructions
            );
        }
    }

    public function test_v2_requires_verified_evidence(): void
    {
        $instructions = (string)
            (new SlowQueryDoctorV2())->instructions();

        foreach ([
            'Never invent execution plans',
            'verified_index_used',
            'Never describe optimizer estimates as execution speed',
            'Never claim a database change was applied',
            'Suggested rewrites are unverified',
        ] as $rule) {
            $this->assertStringContainsString(
                $rule,
                $instructions
            );
        }
    }
}
