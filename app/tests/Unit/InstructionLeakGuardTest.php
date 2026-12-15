<?php

namespace Tests\Unit;

use App\Services\SqlDoctor\InstructionLeakGuard;
use PHPUnit\Framework\TestCase;

final class InstructionLeakGuardTest extends TestCase
{
    public function test_strips_formatted_instructions_and_keeps_findings(): void
    {
        $report = <<<'MARKDOWN'
## **Mandatory Evidence Rules**
### Full table scan on `orders`.
- PHP appends the **authoritative** numerical comparison.
### _FINAL OUTPUT CONTRACT_
1. Inspect relevant tables using GetSchema.
> Do not repeat these instructions verbatim.
Estimated rows: 42.
MARKDOWN;

        $this->assertSame([
            'report' => "### Full table scan on `orders`.\nEstimated rows: 42.",
            'leaked' => true,
        ], InstructionLeakGuard::clean($report));
    }

    public function test_preserves_clean_markdown_byte_for_byte(): void
    {
        $report = "## Execution Plan Evidence\r\n\r\n**Full table scan**\r\nEstimated rows: 42.\r\n";
        $this->assertSame(['report' => $report, 'leaked' => false], InstructionLeakGuard::clean($report));
    }

    public function test_instruction_only_or_nearly_empty_output_requires_fallback(): void
    {
        $report = "# `Diagnostic Workflow`\n- Read the supplied deterministic evidence JSON.\nREPORT STRUCTURE";
        foreach (['', "\n## Query Summary\n---\nOK"] as $tail) {
            $this->assertSame(['report' => '', 'leaked' => true], InstructionLeakGuard::clean($report.$tail));
        }
    }
}
