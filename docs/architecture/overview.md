# Architecture overview

```
WordPress site (this plugin)
  ├── HTTPS ──> gateway (storymakerplugin.com, /wp-json/exaig/v1/*) ──> OpenAI
  └── fallback ──> OpenAI directly, using the site's own API key
```

The gateway owns plans, credits and billing. The plugin never decides how many credits a site has.

## Layout
| Path | Responsibility |
|---|---|
| `ai-story-maker.php` | Bootstrap, constants, `aistma_get_api_url()` |
| `includes/class-aistma-plugin.php` | Loads dependencies, front-end hooks |
| `includes/class-aistma-story-generator.php` | Generation, scheduling, images, subscription status |
| `includes/class-aistma-abilities.php` | Abilities API |
| `includes/class-aistma-content-editor-handler.php` | "Improve content" requests |
| `admin/` | Settings pages, activation wizard, dashboard widgets |
| `public/` | Front-end templates and assets |

## Extension points
- Shortcodes: `aistma_scroller`, `aistma_adsense`, `aistma_posts_gadget`
- Cron: `aistma_generate_story_event`, `schd_ai_story_maker_clear_log`
- Filter: `aistma_allow_gateway_fallback` (return `false` to forbid direct OpenAI calls)
- Constants: `AISTMA_MASTER_URL`, `AISTMA_MASTER_API` (point at another gateway), `AISTMA_GATEWAY_API_KEY`
