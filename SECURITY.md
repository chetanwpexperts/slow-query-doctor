# Security

Use V1 on a private development machine with synthetic data. There is no user authentication or tenant isolation. Keep the demo on loopback and protect access to the Docker daemon, volumes and local environment files.

- Keep the diagnostic account limited to SELECT on the three sample tables. Never supply a root account or connect the initialization scripts to an existing database.
- Never paste credentials, personal data or production SQL. Treat agent output as untrusted advice. Review rewrites and index changes independently.
- Gemini can receive SQL, schema and plan details. Sentry can receive operational metadata. Disable integrations by removing their credentials and recreating the PHP service. Inspect outbound events in a test project before enabling tracing elsewhere.
- Keep debug mode off. Avoid sharing raw logs, environment dumps, rendered Compose configuration, cookies or trace exports. Rotate any exposed credentials at their source.

## Reporting a vulnerability

Use the repository Security tab to report privately if available. Otherwise contact the maintainer privately through their GitHub profile. Include the affected commit, impact and minimal synthetic reproduction steps. Omit secrets and customer data. Please avoid posting exploit details in public issues while a fix is being prepared.

## Experimental AI Telemetry Capture

SENTRY_CAPTURE_AI_CONTENT defaults to false.

Enabling it permits collection of AI input messages,
output messages, tool arguments and tool results.

Use only in isolated experiments with synthetic data.

Never enable for confidential SQL, customer data,
production workloads or unrestricted public submissions.

Existing request, user, exception and system-instruction
redaction remains enabled.

Disabling capture does not delete previously transmitted
telemetry.
