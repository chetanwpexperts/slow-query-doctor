<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Query workspace · Slow Query Doctor</title>
    <link rel="stylesheet" href="/doctor.css">
    <script src="/doctor.js" defer></script>
</head>
<body>
<header><div class="wrap row">
    <strong class="brand"><svg width="34" height="34" viewBox="0 0 34 34" aria-hidden="true">
        <rect width="34" height="34" rx="10" fill="currentColor"/>
        <path d="M5 18h6l4-10 5 18 3-8h6" stroke="white" stroke-width="2.4" fill="none" stroke-linejoin="round"/>
    </svg>Slow Query Doctor</strong>
    <span class="badge">Read-only MySQL</span>
</div></header>
@php
    $samples = [
        'Invisible index' => "SELECT * FROM orders\nWHERE customer_id = 100\n  AND status = 'completed'\nORDER BY order_date DESC;",
        'Leading wildcard' => "SELECT id, name FROM customers\nWHERE name LIKE '%42'\nLIMIT 50;",
        'Grouped totals' => "SELECT category, SUM(stock)\nFROM products\nGROUP BY category;",
    ];
@endphp
<main class="wrap">
    <div class="eyebrow">MySQL diagnostics</div>
    <h1>Query workspace</h1>
    <p>Explore a query plan, spot costly operations and compare index estimates.</p>
    <div class="workspace">
        <form method="post" action="/analyze" class="card editor">
            @csrf
            <div class="row"><label for="sql">SQL editor</label><button type="button" data-copy="sql">Copy SQL</button></div>
            <div class="code">
                <pre aria-hidden="true" id="lines"></pre>
                <textarea name="sql" id="sql" aria-describedby="guidance" spellcheck="false" autocapitalize="off" wrap="off" maxlength="4000" required>{{ $sql ?? reset($samples) }}</textarea>
            </div>
            <div class="row actions">
                <label class="ai"><input type="checkbox" name="use_ai" value="1" @checked($useAi ?? false)> Include Gemini report</label>
                <button class="primary" type="submit"><svg width="15" height="15" viewBox="0 0 16 16" aria-hidden="true"><path fill="currentColor" d="M3 1v14l12-7z"/></svg>Analyze query</button>
            </div>
            <div role="alert" id="error" tabindex="-1" @if(!$errors->any()) hidden @endif>{{ $errors->first() }}</div>
            <div id="loading" role="status" hidden>Analyzing your query…<div class="track"></div></div>
        </form>
        <aside class="card">
            <h2>Sample queries</h2>
            <p>Load an example into the editor.</p>
            @foreach($samples as $title => $sample)
                <button type="button" class="sample" data-query="{{ $sample }}"><span>0{{ $loop->iteration }}</span>{{ $title }}<b>↗</b></button>
            @endforeach
            <small>Use a single SELECT on orders, customers or products. Only the first example compares indexes.</small>
        </aside>
    </div>
    <p class="hint" id="guidance">EXPLAIN only · Up to 4,000 bytes · Gemini receives the SQL and tool results when selected. Use synthetic data.</p>
    <section id="results" tabindex="-1" aria-label="Analysis results">
        @isset($result)
            @include('report')
        @else
            <div class="empty"><strong>Ready for analysis</strong><br>Run the sample to compare a table scan with an invisible index.</div>
        @endisset
    </section>
</main>
</body>
</html>
