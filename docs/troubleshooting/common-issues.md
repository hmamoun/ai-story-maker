# Common issues

Start with the plugin's log page, then the site's PHP error log.

| Symptom | Likely cause | What to check |
|---|---|---|
| `401 missing_api_key` / `invalid_api_key` | No key or stale key | `aistma_gateway_api_key` option |
| Stories generate but credits do not change | Fallback to direct OpenAI | Log for "falling back"; gateway key and reachability |
| `403` no valid subscription | Domain not enrolled, or `www.` mismatch | Subscription page; gateway matches both forms |
| No credits remaining | Allowance used | Plan page |
| Scheduled stories never appear | WP-Cron not running | `aistma_generate_story_event` is scheduled |
