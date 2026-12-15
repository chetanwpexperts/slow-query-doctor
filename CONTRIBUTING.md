# Contributing to Slow Query Doctor

Use a topic branch, the [isolated demo](README.md) and synthetic inputs. Keep changes scoped to a single behavior and include regression tests. Run the full suite, Composer checks and `node --check app/public/doctor.js` before opening a PR. Include screenshots for visual changes and scrub all logs and traces.

## Extension points

Application classes live under `app/app/`. Prefer the existing services and Laravel contracts. Introduce a narrow contract when a second implementation needs one.

### Database adapters

Start with `Services/SqlDoctor/QueryInspector`. Extract the schema, explain and compare methods into an interface, bind the current inspector in `Providers/AppServiceProvider`, then inject that interface into the fallback and tools. Give each adapter its own grammar, allowlist, read-only credentials and timeout policy. Map plan fields to the keys consumed by SqlRules and the report. Keep MySQL invisible-index behavior behind a capability check. Test rejected syntax, session restoration and estimates against a disposable instance of each engine.

### AI providers

The current gateway is `AiDiagnostic::analyze(string $sql): string`. For another Laravel AI driver, configure its credentials in `config/ai.php`, move the Gemini key check into provider-specific configuration and select the driver and model through `config/sqldoctor.php`. Verify tool support and map failures to deterministic results. Preserve quotas, output filtering and telemetry defaults. Mock success, timeouts and missing keys in feature tests.

### Diagnostic rules

Add a condition in `SqlRules::evaluate` using validated SQL or EXPLAIN fields. Return a stable unique ID, severity, finding and actionable recommendation. Add a table name where relevant. Test a matching plan, a counterexample and missing fields. Both the fallback and AskRules consume this service.

### Agent tools

Implement `Laravel\\Ai\\Contracts\\Tool` under `Ai/Tools` with a description, typed JSON schema and handle method. Follow RunExplain for validation and safe error handling. Delegate database work to the inspector. Register the tool in `SlowQueryDoctor::tools()` and explain when to call it in the instructions. Test hostile arguments, bounded output and the absence of secrets. Never give a tool write access.
