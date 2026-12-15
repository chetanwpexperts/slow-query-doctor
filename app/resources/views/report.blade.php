@php
    $index = $result['index_verification'];
    $verified = $index['verification_status'] === 'verified_index_used';
@endphp
<div class="row heading"><h2>Diagnostic report</h2><small>{{ $result['duration_ms'] }} ms analysis · {{ count($result['diagnostic_rules']) }} findings</small></div>
<div class="card report">
    <div class="row"><strong>Analyzed SQL</strong><button type="button" data-copy="analyzed">Copy SQL</button></div>
    <pre id="analyzed">{{ $result['query'] }}</pre>
    @if($verified)
        @php
            $before = $index['estimated_rows_before'];
            $after = $index['estimated_rows_after'];
            $delta = $index['estimated_reduction_percent'];
        @endphp
        <h3>Verified index comparison</h3>
        <div class="comparison">
            @foreach(['Before' => $before, 'With invisible index' => $after] as $label => $rows)
                <div>{{ $label }}<strong>{{ number_format($rows) }}</strong>estimated rows
                    <progress aria-label="{{ $label }}" value="{{ $rows }}" max="{{ max($before, $after) }}"></progress>
                </div>
            @endforeach
            <div>Estimated change<strong>{{ abs($delta) }}%</strong>{{ $delta > 0 ? 'fewer rows' : ($delta < 0 ? 'more rows' : 'no change') }}</div>
        </div>
        <p>MySQL selected the existing invisible index <code>idx_orders_customer_status_date</code> with invisible indexes enabled for this session. Review workload impact before changing visibility. No index was created or altered.</p>
    @elseif($index['verification_status'] === 'candidate_index_not_used')
        <p>The comparison did not verify a switch to the candidate index.</p>
    @else
        <p>Index comparison is available for the Invisible index sample only.</p>
    @endif
    <h3>MySQL execution plan</h3>
    <p>Optimizer estimates only. Query runtime was not measured.</p>
    @foreach(['Baseline' => $result['execution_plan'], 'Invisible indexes enabled' => $index['after'] ?? []] as $label => $plan)
        @foreach($plan as $row)
            @php($row = (array) $row)
            <details>
                <summary>{{ $label }} · {{ $row['table'] ?? 'No table' }} · {{ $row['type'] ?? '—' }} · {{ $row['rows'] ?? 'Unknown' }} estimated rows</summary>
                <dl>@foreach($row as $field => $value)<dt>{{ $field }}</dt><dd>{{ $value ?? '—' }}</dd>@endforeach</dl>
            </details>
        @endforeach
    @endforeach
    <h3>Baseline findings</h3>
    @forelse($result['diagnostic_rules'] as $rule)
        <div class="finding"><span class="{{ $rule['severity'] }}">{{ $rule['severity'] }}</span><div><strong>{{ $rule['finding'] }}</strong><p>{{ $rule['recommendation'] }}</p></div></div>
    @empty
        <p>No configured rules matched this plan.</p>
    @endforelse
</div>
@if($result['ai_generated'])
    <article class="card report"><h2>Gemini report</h2><p>Review generated suggestions before use.</p>
        <div class="markdown">{!! \App\Services\SqlDoctor\ReportMarkdown::render($result['ai_report']) !!}</div>
    </article>
@elseif($result['fallback_reason'] !== 'ai_disabled')
    <p role="status">{{ match ($result['fallback_reason']) {
        'ai_capacity_limited' => 'Gemini request limit reached.',
        'ai_unavailable', 'provider_configuration_error' => 'Gemini is unavailable. Check the API key and model configuration.',
        default => 'Gemini could not complete the report.',
    } }} Showing deterministic results.</p>
@endif
