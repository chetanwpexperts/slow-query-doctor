# Slow Query Doctor

**A read-only MySQL query lab for the DEV Sentry Agent Tracing Challenge.**

Paste a supported SELECT and inspect the optimizer's plan before asking Gemini for an explanation. The plan, rule findings and sample index comparison work without API keys. With tracing enabled, Sentry can show the agent invocation, model calls and diagnostic tools.

[Quick start](#run-the-standalone-demo) · [Architecture](#how-it-works) · [Competition demo](docs/DEMO.md) · [Security](SECURITY.md) · [Roadmap](ROADMAP.md)

## Run the standalone demo

Use Git and Docker with Compose v2 and Linux containers. Run these commands from a terminal on macOS, Windows with Docker Desktop, or Linux. The first start needs internet access for images and Composer packages.

```sh
git clone --branch main https://github.com/chetanwpexperts/slow-query-doctor.git
cd slow-query-doctor
docker compose -f compose.demo.yaml up --build -d
```

Open [the workspace](http://127.0.0.1:8080). The first build can take several minutes. No local PHP, Node, MySQL, environment file or migrations are required.

1. Leave **Include Gemini report** unchecked and click **Analyze query**.
2. Compare the estimated rows for the two plans. Expand **Invisible indexes enabled** to inspect the selected key.
3. Load **Leading wildcard** or **Grouped totals** to try other rules. Copy the analyzed SQL to keep a record while editing the next query.

The initial query is

```sql
SELECT * FROM orders
WHERE customer_id = 100
  AND status = 'completed'
ORDER BY order_date DESC;
```

The demo seeds 10,000 customers, 5,000 products and 100,000 orders. The sample usually changes from a full scan to a lookup of two rows. MySQL statistics affect the estimates. The percentage describes the change in estimated rows. Analysis duration includes application work and any AI request. Neither measures SELECT execution time.

### Manage the demo

```sh
docker compose -f compose.demo.yaml ps -a
docker compose -f compose.demo.yaml logs --tail=60 php mysql nginx
docker compose -f compose.demo.yaml down
```

The one-shot secrets service should exit successfully. MySQL initializes only on an empty database volume. A startup failure can leave a partial database. Check logs before resetting. **Only for a disposable demo**, add `-v` to the down command to delete all demo volumes, including data and generated passwords. Restart with the installation command. Keep the database and credential volumes together. Recreating PHP rotates its application key, so refresh the page if a session expires.

Use the explicit demo file every time. The existing `compose.yaml` and `deploy/` target a separate production environment.

## Configuration

Set optional variables in your shell or in an ignored `.env` at the repository root, then run the demo up command again. A local Laravel installation reads `app/.env` instead. The demo does not mount that file.

| Variable | Demo default | Use |
| --- | --- | --- |
| `DEMO_PORT` | 8080 | Choose a free loopback port and update your browser URL |
| `GEMINI_API_KEY` | empty | Enable opt-in reports with a Google API key |
| `AI_MODEL` | gemini-3.5-flash-lite | Choose a Gemini model with tool support available to your account |
| `SENTRY_LARAVEL_DSN` | empty | Send telemetry to your Sentry project |
| `SENTRY_TRACES_SAMPLE_RATE` | 0 | Set to 1 for a short local tracing session, then reduce or disable |

### Trace a request in Sentry

1. Set the Gemini key, Sentry DSN and a positive trace sampling rate. Repeat the demo up command to recreate PHP with these values.
2. Submit the synthetic sample with Gemini selected. Confirm that a generated report appeared. A fallback still shows the MySQL evidence.
3. In Sentry Traces, find the recent POST /analyze request. Expand `gen_ai.invoke_agent`, `gen_ai.chat` and any `gen_ai.execute_tool` spans. Tool choices and token data vary by model.
4. Check for sensitive content before sharing. If no trace appears, check the project, time window, sampling rate and outbound access. See the [three-minute demonstration](docs/DEMO.md).

### Local PHP development

For local PHP development use PHP 8.3 with PDO MySQL, mbstring, intl, curl, XML and ZIP, plus Composer 2. In `app/`, copy `.env.example` to `.env`, run `composer install` and `php artisan key:generate`. Point `DOCTOR_DB_HOST`, `DOCTOR_DB_PORT`, `DOCTOR_DB_USERNAME` and `DOCTOR_DB_PASSWORD` at a separately provisioned disposable MySQL 8 instance with the same schema and SELECT grants as the demo. Leave `DB_SOCKET` empty for TCP. The database name is fixed to `sqldoctor`. Start with `php artisan serve`. The Docker demo keeps MySQL internal.

## How it works

```mermaid
flowchart TD
    UI[Blade workspace] -->|Fetch + CSRF| Gate[Controller and SQL validator]
    Gate --> Base[Deterministic analysis]
    Base --> Inspector[QueryInspector and IndexComparison]
    Inspector -->|EXPLAIN and metadata| DB[(MySQL reader)]
    Base --> Rules[SqlRules]
    Base --> Report[Blade report]
    Base -->|Opt-in and quota available| Agent[Laravel AI agent with Gemini]
    Agent --> Tools[GetSchema · RunExplain · AskRules · SuggestFix]
    Tools --> Inspector
    Tools --> Rules
    Agent -->|Filtered Markdown| Report
    Agent -.->|Optional agent and tool spans| Sentry[Sentry]
    Report -->|JSON with rendered HTML| UI
```

The [extension guide](CONTRIBUTING.md) maps database inspection, AI configuration, diagnostic rules and tool registration to the current classes. V1 ships only the MySQL and Gemini paths.

| Component | Responsibility |
| --- | --- |
| Blade, `public/doctor.js` and `doctor.css` | Local assets, Fetch submission, error feedback and expandable plans |
| `DiagnosticController` | Validate the form, apply AI quotas and return HTML or a JSON envelope with a Blade fragment |
| `QueryValidator` and `QueryInspector` | Enforce a restricted grammar and table list, set session limits and obtain EXPLAIN evidence |
| `DiagnosticFallback` and `SqlRules` | Build the baseline and flag scans, filesorts, wildcard patterns and other findings |
| `IndexComparison` | Compare the supported sample with invisible indexes disabled and enabled, restoring the session setting in a finally block |
| `DiagnosticService` and `AiDiagnostic` | Add optional model output after deterministic analysis |
| `SlowQueryDoctor` | Register GetSchema, RunExplain, AskRules and SuggestFix with Laravel AI |
| `ReportMarkdown` | Strip raw HTML, links and images and retain formatted text and code |

V1 accepts a single SELECT on orders, products or customers. It supports simple projections, selected aggregates, literal comparisons, GROUP BY, ORDER BY and LIMIT up to 1,000. Inputs are limited to 4,000 bytes. Joins, comments, subqueries, arbitrary functions, DDL and writes are outside the grammar. The verified comparison is specific to the sample. A rewrite comparison cannot prove semantic equivalence.

## Security and privacy

The demo publishes only Nginx on loopback. MySQL grants the diagnostic account SELECT on three tables. The PHP container has no MySQL administrator credential. Diagnostics use EXPLAIN, schema metadata and session settings. The existing invisible index stays invisible. Review any proposed visibility change with a DBA.

Laravel enforces CSRF and five analysis requests per minute per client. AI requests share a global lock, three attempts per client per hour and 50 per UTC day. The CSP permits local assets. SQL remains in the editor and invalid SQL is excluded from flashed form input.

**Use synthetic data only.** Gemini receives the submitted SQL and tool evidence when selected. Sentry agent tracing is configured without prompt or output capture, SQL spans, HTTP client spans or request bodies. Review [SECURITY.md](SECURITY.md) before sharing diagnostics.

## Test and extend

With the demo running, execute

```sh
docker compose -f compose.demo.yaml exec php sh /start.sh vendor/bin/phpunit
docker compose -f compose.demo.yaml exec php composer validate --no-check-publish
docker compose -f compose.demo.yaml exec php composer audit --locked
```

Append `--filter ReleaseTest` for the V1 regressions. The test wrapper loads the generated reader password and disables external credentials. For local PHP use `vendor/bin/phpunit` in `app/` with the same disposable fixture. Tests use the named doctor connection even when the default test connection is SQLite. CI builds the demo, checks the homepage, runs PHPUnit and audits Composer dependencies.

See [CONTRIBUTING.md](CONTRIBUTING.md) for extension points and [ROADMAP.md](ROADMAP.md) for planned work.

## Production compatibility

The demo uses internal MySQL TCP, generated credentials, writable Docker volumes and local HTTP. The existing production stack serves `app/public` directly through Nginx on `127.0.0.1:8105`, uses TLS termination upstream, secure cookies and a read-only application mount with writable storage and bootstrap cache. Keep the production socket at `/tmp/mysql.sock` in PHP, the existing reader credentials and the host TLS proxy. Never copy the demo environment over production.

The [operator script](docs/production.sh) is for a clean, existing Git checkout at `/cdata/sqldoctor` after merge. It requires installed dependencies, the existing running containers, Bash, curl with retry-all-errors support and an unchanged schema and stack. Review it before use. It verifies row counts and the invisible index before and after, uses a detached checkout, clears only config and compiled views, and restarts only project PHP. It never seeds or migrates. The previous commit is recorded in Git metadata. A failed smoke check requires operator review and manual rollback. The demo commands above are for local use only.

## Controlled Agent Experiment

- v1: Original agent with four diagnostic tools.
- v2: Deterministic PHP evidence and one compact schema tool.

Environment variables:

- DOCTOR_AGENT_MODE=v1
- SENTRY_CAPTURE_AI_CONTENT=false

V1 remains the default. Both modes use the same model,
SQL validator and read-only database access.

V2 receives deterministic EXPLAIN results, SQL rule
findings and index verification evidence.

V2 does not independently verify arbitrary SQL rewrites.
Optimizer estimates are not measured execution speed.

Sentry transactions are tagged with agent_mode.

AI content capture is disabled by default.
Enable it only in isolated synthetic demo experiments.
Never enable it on unrestricted public instances.

Compare latency, model calls, tool calls, tokens,
estimated cost, errors and diagnostic accuracy.
