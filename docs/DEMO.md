# Competition demo · 3 minutes

Use a disposable instance and synthetic inputs. Before recording, open the workspace and a private Sentry project in separate tabs. Configure Gemini and Sentry using the [README](../README.md#configuration). Verify the model supports tool calls. Allow for the three-per-hour AI quota. Hide API keys, DSNs, cookies, account details and other projects.

**0:00–0:40 · Establish the baseline**

Load **Invisible index**, leave Gemini off and select **Analyze query**. Expand **Baseline**. Point to the table, access type, selected key and estimated rows. Explain the findings actually returned, such as a full scan or filesort. No AI is needed for this step.

**0:40–1:20 · Show the comparison**

Expand **Invisible indexes enabled**. If MySQL selected `idx_orders_customer_status_date`, show the before and after estimates and read the displayed percentage. The index already exists. The second EXPLAIN changes only session visibility, then restores the setting. If the optimizer did not select it, describe the result as unverified. Never present these estimates as elapsed time saved or a speedup.

**1:20–2:10 · Add Gemini**

Keep the query unchanged, select **Include Gemini report** and analyze again. Point out the retained input, deterministic evidence and a recommendation in the rendered report. Compare it with the actual plan. A rewrite needs independent correctness testing. If the provider fails, show the fallback honestly and retry after fixing credentials or quota.

**2:10–3:00 · Follow the trace**

Open Sentry Traces in the same project's recent time window. Locate the analysis request by time, route or transaction name. Expand the agent, model and tool spans actually recorded. Inspect model name, duration, available token counts and tool names. Explain which calls gathered evidence. Check that SQL, prompts, tool arguments, results and keys are absent before sharing any capture. Finish by distinguishing end-to-end analysis duration from query execution time.

A mock is appropriate for QA. A competition claim about live Gemini or Sentry needs a real successful run and a reviewed trace.
