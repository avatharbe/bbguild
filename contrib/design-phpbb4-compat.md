# phpBB 4 Compatibility — Migration Plan

*Prepared Dec 2026. phpBB 4.0.0-a2 released Apr 2026; stable date TBD.*

## phpBB 4 status

- **4.0.0-a2** released 2026-04-27 (developer/tester preview, not production)
- Symfony backend moved from 6.4 → **7.4**
- Minimum PHP raised from 8.1 → **8.2**
- Extension catalog introducing a `phpbb-4-compatible` composer extra flag
- `$user->lang[...]` array access marked `@deprecated — to be removed: 4.0.0`
- Stated goal: extensions written for 4.0 stay compatible across all 4.x releases

## Current bbGuild baseline

- `MIN_PHPBB_VERSION = '3.3.0'` / `MIN_PHP_VERSION = '8.1.0'`
- `composer.json` soft-require: `>=3.3.0,<3.4.0@dev`
- Symfony component usage: `EventSubscriberInterface`, `JsonResponse`, `Routing\Exception\RouteNotFoundException`
- DB layer: `phpbb\db\driver\driver_interface` (the standard abstraction — expected to survive)
- Templates: 25 `.html` Twig templates using phpBB's `{% DEFINE %}` / `{% INCLUDE %}` syntax
- DI: `phpbb\di\service_collection` (the phpBB 3.3-safe alternative to `!tagged_iterator`)

## Deprecation audit

### Critical — will break on phpBB 4

| Pattern | Count | Files | Migration |
|---|---|---|---|
| `$user->lang[...]` array access | 18 sites | game.php, classes.php, recruitment.php, validator.php | → `$language->lang('KEY')` (service already injected in most files) |
| `trigger_error()` for user messages | 117 sites | 18 files (ucp, acp, controllers, models) | → `throw new \phpbb\exception\http_exception()` or controller redirect with flash message |
| `global $...` variable access | 33 sites | ucp/bbguild_module.php (12), recruitment.php (4), curl.php, game.php, guild_context.php, etc. | → constructor DI injection |
| `confirm_box()` global function | 6 sites | ucp/bbguild_module.php, admin_main.php, admin_portal.php | → phpBB 4's confirmation service (API TBD) |
| `get_username_string()` global function | 4 sites | log.php, player.php, player_detail.php | → `\phpbb\user_loader` service |
| `append_sid()` global function | 16 sites | ucp/bbguild_module.php, admin_main.php, admin_games.php, admin_guild.php | → `\phpbb\controller\helper::route()` where possible |
| `$user->data[...]` access | 3 sites (prod) | release_2_0_0.php (migration, runs once) | → `$user->id()` or equivalent 4.0 accessor |

### Likely — Symfony 7.4 compat

| Pattern | Risk | Migration |
|---|---|---|
| `Symfony\Component\EventDispatcher\EventSubscriberInterface` | May move to `Symfony\Contracts\EventDispatcher\` | Watch phpBB 4 — likely re-exported; update `use` statement |
| `phpbb\di\service_collection` | May gain `!tagged_iterator` support in 4.x | No action needed if `service_collection` is kept |

### Safe — expected to survive

| Pattern | Notes |
|---|---|
| `phpbb\db\driver\driver_interface` | Core DB abstraction, no deprecation signals |
| `phpbb\request\request_interface` | Symfony HttpFoundation under the hood |
| `phpbb\language\language` service | The replacement for `$user->lang` — already used in newer code |
| `phpbb\config\config` service | Stable |
| Twig `{% DEFINE %}` / `{% INCLUDE %}` | phpBB's Twig extensions — expected in 4.x |
| `phpbb\extension\base` | Extension lifecycle hooks |
| Route definitions in `config/routing.yml` | Standard Symfony routing |
| DI definitions in `config/services.yml` | Standard Symfony DI |

## Migration strategy

### Phase 1: Dual-compatible cleanup (can ship in 2.3.0, runs on 3.3)

These changes are backwards-compatible — they use APIs that already exist in phpBB 3.3 and are expected in 4.0:

1. **Replace `$user->lang[...]` → `$language->lang('KEY')`** (18 sites)
   - `$language` service already injected in most classes
   - Where not injected: add it via constructor DI
   - 3.3-safe: `$language->lang()` has existed since phpBB 3.2

2. **Replace `get_username_string()` → `$user_loader` service** (4 sites)
   - `phpbb\user_loader::get_username_string()` exists in 3.3

3. **Eliminate `global $...` variables** (33 sites)
   - The biggest offender is `ucp/bbguild_module.php` (12 globals) — phpBB's UCP module architecture makes this hard since the module class is instantiated by the framework, not DI. The 3.3-compatible approach is `$phpbb_container->get(...)` in the module constructor (already partially done).
   - `recruitment.php` (4 globals) and other models: convert to constructor-injected DI services.

4. **Raise PHP minimum to 8.2**
   - phpBB 4 requires 8.2; bbGuild's codebase already uses no 8.1-only features that break on 8.2
   - Bump `MIN_PHP_VERSION` and `composer.json`

5. **Widen `soft-require`** in composer.json:
   - From: `"phpbb/phpbb": ">=3.3.0,<3.4.0@dev"`
   - To: `"phpbb/phpbb": ">=3.3.0,<4.1.0@dev"` (accept 3.3 and 4.0)
   - Add `"phpbb-4-compatible": true` to composer `extra` when the catalog requires it

### Phase 2: phpBB 4-only changes (ship when 4.0 stable drops, or as a compatibility layer)

These require APIs that may only exist in phpBB 4:

1. **Replace `trigger_error()` → exceptions/redirects** (117 sites)
   - This is the largest migration. phpBB 4 is expected to replace `trigger_error` with proper exceptions / flash messages, but the exact API isn't finalised in alpha.
   - **Interim approach:** wrap `trigger_error` in a helper method now, so the 117 call sites become 1 method to change later.
   - In controllers: return `RedirectResponse` with a session flash message.
   - In models: throw typed exceptions, catch in controllers.

2. **Replace `confirm_box()` → 4.0 confirmation service** (6 sites)
   - API not yet public. Watch for phpBB 4 alpha releases.

3. **Replace `append_sid()` → `helper::route()`** (16 sites)
   - For ACP/UCP links: phpBB 4's admin routing may change significantly. The current `append_sid("index.$phpEx", 'i=-avathar-...')` pattern is tightly coupled to 3.x's module loading.
   - **Interim:** no action until phpBB 4's ACP routing is documented.

4. **`EventSubscriberInterface` namespace** — update `use` statement if Symfony Contracts split lands.

### Phase 3: Architecture modernisation (optional, for 4.x-only branch)

If phpBB 4 delivers on its modernisation promises:

- **UCP module → controller-based routes** — if phpBB 4 deprecates the `ucp_module` class pattern, convert `ucp/bbguild_module.php` (the worst globals offender) to a proper Symfony controller.
- **ACP module → controller-based routes** — same for `acp/*_module.php`.
- **Typed config** — if phpBB 4 adds typed config accessors.

## Recommended timeline

| When | What | Risk |
|---|---|---|
| **2.3.0** (2027-01-15) | Phase 1: dual-compatible cleanup. Ships on 3.3, ready for 4.0. | Low — all APIs exist in 3.3 |
| **phpBB 4.0 beta** | Test bbGuild on 4.0 beta, identify remaining breaks | Medium — unknown API changes |
| **2.4.0 or 3.0.0** | Phase 2 + widened version constraint. First release supporting 4.0. | Medium — depends on 4.0 API stability |
| **Future** | Phase 3: drop 3.3 support, full 4.x modernisation | Low — by then 4.x patterns are stable |

## Effort estimate

| Phase | Sites to change | Estimated effort |
|---|---|---|
| Phase 1 (dual-compat) | ~73 sites | 2–3 days |
| Phase 2 (trigger_error + confirm_box) | ~123 sites | 3–5 days |
| Phase 3 (UCP/ACP modernisation) | 2 large modules | 5+ days |

## Plugin impact

All 9 game plugins (bbguildwow, bbguildeq2, etc.) will need the same audit. bbguildwow is the largest; the others are thin installers. The same patterns apply:
- `$user->lang[...]` → `$language->lang()`
- `trigger_error()` → exceptions
- `global $...` → DI

The pairing-lock system means core + all plugins must ship together, so the phpBB 4 compat work ships as a coordinated train, same as today.

## References

- [phpBB 4.0.0-a2 blog post](https://blog.phpbb.com/2026/04/27/phpbb-4-0-0-a2-release/)
- [phpBB tracker: extension catalog compat flag](https://tracker.phpbb.com/browse/PHPBB-17561)
- [area51 discussion: phpBB 4 extension compat](https://area51.phpbb.com/phpBB/viewtopic.php?start=20&t=50141)
