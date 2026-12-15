<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="description" content="Diagnose slow MySQL queries using AI agents, verified execution plans and deterministic SQL optimization rules.">
<title>Slow Query Doctor — SQL Performance Intelligence</title>

<style>
*{box-sizing:border-box}
body{margin:0;background:#f4f7fb;color:#172033;font-family:system-ui,-apple-system,sans-serif}
header{background:#fff;border-bottom:1px solid #e2e8f0;padding:20px 5%}
nav{max-width:1150px;margin:auto;display:flex;justify-content:space-between;align-items:center;gap:15px}
.brand{font-size:21px;font-weight:800;letter-spacing:-.8px}
.brand span{color:#2563eb}
.badge{background:#e8f5ed;color:#166534;padding:7px 12px;border-radius:20px;font-size:12px;font-weight:600}
main{max-width:1150px;margin:auto;padding:45px 20px}
.hero{margin-bottom:32px}
.eyebrow{color:#2563eb;font-size:12px;font-weight:800;letter-spacing:2px}
h1{font-size:clamp(32px,5vw,52px);line-height:1.12;letter-spacing:-2px;margin:14px 0}
h2{font-size:20px;letter-spacing:-.5px}
p{line-height:1.7;color:#64748b}
.panel{background:white;border:1px solid #e2e8f0;border-radius:16px;padding:25px;margin-bottom:24px;box-shadow:0 5px 20px #17203306}
textarea{width:100%;min-height:180px;background:#101827;color:#dbeafe;border:1px solid #334155;border-radius:10px;padding:20px;font:14px/1.8 monospace;resize:vertical}
button{background:#2563eb;color:white;border:0;border-radius:9px;padding:13px 22px;font-size:14px;font-weight:700;cursor:pointer}
button:hover{background:#1d4ed8}
button:disabled{opacity:.6;cursor:wait}
.actions{display:flex;align-items:center;justify-content:space-between;gap:15px;flex-wrap:wrap;margin-top:18px}
.note{font-size:12px;color:#64748b}
.metrics{display:grid;grid-template-columns:repeat(4,1fr);gap:15px;margin-bottom:24px}
.metric{background:#fff;border:1px solid #e2e8f0;border-radius:12px;padding:20px}
.metric small{display:block;color:#64748b;margin-bottom:10px}
.metric strong{font-size:25px;letter-spacing:-1px;overflow-wrap:anywhere}
.green{color:#15803d}
.rule{border-bottom:1px solid #e2e8f0;padding:15px 0}
.rule:last-child{border:0}
.severity{font-size:11px;font-weight:800;text-transform:uppercase;color:#92400e;background:#fef3c7;border-radius:5px;padding:4px 8px}
pre{background:#f8fafc;border:1px solid #e2e8f0;padding:18px;border-radius:10px;white-space:pre-wrap;overflow-wrap:anywhere;font-size:13px;line-height:1.7}
.error{background:#fef2f2;color:#991b1b;padding:15px;border-radius:8px;margin-bottom:15px}
.bar{height:12px;background:#e2e8f0;border-radius:8px;overflow:hidden;margin:10px 0 20px}
.bar div{height:100%;border-radius:8px}
footer{text-align:center;padding:25px;color:#64748b;font-size:12px}
@media(max-width:750px){.metrics{grid-template-columns:repeat(2,1fr)}main{padding-top:25px}.panel{padding:18px}}
</style>
</head>
<body>

<header>
<nav>
<div class="brand">Slow Query <span>Doctor</span></div>
<div class="badge">Read-only diagnostics</div>
</nav>
</header>

<main>

<section class="hero">
<div class="eyebrow">SQL PERFORMANCE INTELLIGENCE</div>
<h1>Find the bottleneck.<br>Verify the improvement.</h1>
<p>Analyze MySQL execution plans, identify performance problems and explore evidence-backed optimizations.</p>
</section>

<section class="panel">
<h2>Query workspace</h2>

@if($errors->any())
<div class="error">{{ $errors->first() }}</div>
@endif

<form method="POST" action="{{ route('doctor.analyze') }}">

@csrf

<textarea name="sql" maxlength="4000" required spellcheck="false">{{ old('sql', $sql ?? "SELECT * FROM orders WHERE customer_id = 100 AND status = 'completed' ORDER BY order_date DESC") }}</textarea>

<div class="actions">
<label>
<input type="checkbox" name="use_ai" value="1">
Enable AI-assisted analysis
</label>

<button type="submit">Analyze query &rarr;</button>
</div>

<p class="note">
Demo database: orders, customers and products.
Only restricted SELECT queries are supported.
AI mode sends your query to the configured AI provider.
Do not submit confidential information.
</p>

</form>
</section>

@isset($result)

@php
$index = $result['index_verification'] ?? [];
$verified = ($index['verification_status'] ?? '') === 'verified_index_used';
@endphp

<section class="metrics">

<div class="metric">
<small>Diagnostic mode</small>
<strong>{{ $result['ai_generated'] ? 'AI-assisted' : 'Rules' }}</strong>
</div>

<div class="metric">
<small>Diagnostic duration</small>
<strong>{{ $result['duration_ms'] }} ms</strong>
</div>

<div class="metric">
<small>Findings</small>
<strong>{{ count($result['diagnostic_rules']) }}</strong>
</div>

<div class="metric">
<small>Estimated row reduction</small>
<strong class="green">{{ $verified ? $index['estimated_reduction_percent'].'%' : 'N/A' }}</strong>
</div>

</section>

@if($verified)
<section class="panel">
<h2>Verified index comparison</h2>

<p>Before optimization: <strong>{{ number_format($index['estimated_rows_before']) }} estimated rows</strong></p>

<div class="bar">
<div style="width:100%;background:#dc2626"></div>
</div>

<p>With candidate index: <strong>{{ number_format($index['estimated_rows_after']) }} estimated rows</strong></p>

<div class="bar">
<div style="width:{{ max(0.5, min(100, 100 * $index['estimated_rows_after'] / max(1, $index['estimated_rows_before']))) }}%;background:#16a34a"></div>
</div>

<pre>CREATE INDEX idx_orders_customer_status_date
ON orders (customer_id, status, order_date);</pre>

<p class="note">
Verified using MySQL EXPLAIN and a pre-existing invisible index.
These are optimizer estimates, not measured query execution times.
The diagnostic did not modify database records or indexes.
</p>

</section>
@endif

<section class="panel">
<h2>Diagnostic findings</h2>

@forelse($result['diagnostic_rules'] as $rule)

<div class="rule">
<span class="severity">{{ $rule['severity'] }}</span>
<strong>{{ $rule['id'] }} — {{ $rule['finding'] }}</strong>
<p>{{ $rule['recommendation'] }}</p>
</div>

@empty
<p>No configured diagnostic rules were triggered.</p>
@endforelse

</section>

<section class="panel">
<h2>MySQL execution plan</h2>
<pre>{{ json_encode($result['execution_plan'], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
</section>

@if(!empty($result['ai_report']))
<section class="panel">
<h2>AI optimization report</h2>
<pre>{{ $result['ai_report'] }}</pre>
<p class="note">AI recommendations require review before production use.</p>
</section>
@elseif(!empty($result['fallback_reason']) && $result['fallback_reason'] !== 'ai_disabled')
<section class="panel">
<h2>Deterministic fallback</h2>
<p>AI analysis is temporarily unavailable or has reached its usage limit. Database-backed diagnostics remain available.</p>
</section>
@endif

@endisset

</main>

<footer>
Slow Query Doctor &middot; Laravel AI SDK &middot; Sentry Agent Tracing
</footer>

</body>
</html>
