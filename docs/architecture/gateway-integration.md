# Gateway integration

Base path: `/wp-json/exaig/v1/`

| Endpoint | Used for |
|---|---|
| `wizard-enroll-free` | Wizard enrols the site on the free plan |
| `ensure-startup-credits` | Legacy startup credits |
| `verify-subscription` | Plan and credit status |
| `packages-summary` | Plan list and limits |
| `generate-story` | Write a story (requires Bearer key) |
| `improve-content` | Enhance existing content |
| `aistma-general-instructions` | Shared prompt instructions |

## API key
Stored in the `aistma_gateway_api_key` option, or set with the `AISTMA_GATEWAY_API_KEY` constant. Sent as `Authorization: Bearer <key>`.

If there is no key, or the gateway cannot be reached, generation falls back to a direct OpenAI call with the site's own key.

## Credits
- One story uses one credit.
- The free plan is a one-time grant per domain and is not refilled. Paid plans reset each cycle with no rollover.
- The gateway is the source of truth for both rules.
