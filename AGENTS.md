<EXTREMELY_IMPORTANT>
You use antislop (Anti Slop: Rules for AI Coding Agents). It is a filter, not a style guide: it stops generic AI slop in generated UI, copy, and code, without prescribing aesthetics.

For UI, copy, people, mobile layout, or code comments work, load the matching antislop skill before starting. The existing Codex plugin is enabled globally. Read the actual installed files below; do not install duplicate project copies:
- Core filter, always on: `C:/Users/genji/.codex/plugins/cache/anti-slop/antislop/4.0.1/skills/antislop/SKILL.md`
- UI / visual: `C:/Users/genji/.codex/plugins/cache/anti-slop/antislop/4.0.1/skills/antislop-ui/SKILL.md`
- Copy & text: `C:/Users/genji/.codex/plugins/cache/anti-slop/antislop/4.0.1/skills/antislop-copywriting/SKILL.md`
- People: `C:/Users/genji/.codex/plugins/cache/anti-slop/antislop/4.0.1/skills/antislop-human/SKILL.md`
- Mobile / responsive: `C:/Users/genji/.codex/plugins/cache/anti-slop/antislop/4.0.1/skills/antislop-layoutmobile/SKILL.md`
- Code comments: `C:/Users/genji/.codex/plugins/cache/anti-slop/antislop/4.0.1/skills/antislop-code/SKILL.md`
Before starting, follow the core's "Two Usage Modes" section: explicit session instruction first, then global preference, then ask. For a resolved mode, announce `antislop active: <mode> (session override).` or `antislop active: <mode> (global preference).` once, using the actual mode and source. Ask only when no mode is resolved.
</EXTREMELY_IMPORTANT>

# HAI+ Laravel Development Rules

## Project workflow

1. Read the relevant requirements in `design/reference/PRD_HAIapp.pdf`, current implementation, and any API contract supplied for the task. Read `DESIGN.md` as design data for UI work. Mockup values do not establish business rules. Report missing requirements rather than inventing them.
2. Use the local Graphify graph for structural orientation, then inspect the source it identifies. The index covers code, not PRD/design semantics, and cannot prove runtime behavior or complete Laravel dynamic relationships.
3. Use the enabled Ponytail plugin at `C:/Users/genji/.codex/plugins/cache/ponytail/ponytail/5.3.3/skills/ponytail/SKILL.md`. Follow its documented level and activation rules; reuse existing code and make the smallest complete change. Do not weaken validation, security, accessibility, or tests for brevity.
4. Apply the relevant Antislop skills with their original mode rules. Do not infer a mode from a setup/audit request. Preserve design assets unless the requested task explicitly changes them.
5. For backend changes, follow the API testing skill below, run targeted tests, then the full regression suite. Review changed code and its callers for correctness, authorization, ownership, side effects, and regressions; the installed review skill is `C:/Users/genji/.codex/plugins/cache/ponytail/ponytail/5.3.3/skills/ponytail-review/SKILL.md`.
6. Refresh Graphify after code changes and report actual commands, results, changed files, uncovered scenarios, and blockers. Never claim installation, configuration, or successful execution based only on file presence.

Installed plugin cache versions may move after an upgrade. Resolve a moved path through the enabled plugin's skill catalog and manifest, verify its official repository, and update these references; do not silently use an unrelated copy.

## Backend API security

- Use Laravel `id()` and `foreignId()->constrained()` for domain PK/FK in MySQL. Keep `BIGINT UNSIGNED` in both sides of each numeric relationship. Framework session and queue string keys follow their native formats.
- Give each domain resource exposed by REST, downloads or exports an immutable lowercase UUID v4 `public_id` with a `NOT NULL` and `UNIQUE` constraint and an automatic generator. Validate v4 format in route and payload identifiers. Resolve the UUID inside the authorized query and retain numeric identifiers for joins, audit storage and transactions.
- Whitelist response and CSV fields. Expose public identifiers as `id` and in relationship fields. Keep numeric PK/FK, private file keys, credentials, and unnecessary personal data out of API responses, exports, and signed URLs.
- Require authentication and role authorization on protected endpoints. Scope every member read, write, and file download to the authenticated owner and verify nested resources belong to the requested parent. Signed URLs and UUIDs remain subject to those checks. Admin Operational only receives the data and actions permitted by the PRD.
- Validate inputs and write only explicitly allowed fields. Keep relevant FK and uniqueness constraints, use transactions for related state changes, and preserve idempotency for check-ins and point credits.
- Apply named rate limiters to public and authenticated API traffic, with tighter limits on login and uploads. Preserve CSRF for browser sessions and use HTTPS-only session cookies in production. Return generic error responses for denied, missing, or failed resources. Preserve useful validation fields and rate-limit headers. Keep stack traces, SQL, sensitive payloads, and credentials out of API errors and database-error logs.
- Test UUID generation and constraints, malformed and internal IDs, role and cross-account access including valid signed links, write field allowlists, rate limiting, and error redaction using the isolated Laravel test suite. Describe migration locks and API breaking changes before applying them. Backfill existing resources without rekeying or removing rows.

## Graphify

- Official source: https://github.com/Graphify-Labs/graphify ; installed CLI: `C:/Users/genji/.local/bin/graphify.exe` (0.9.112).
- Read the bundled Codex skill at `C:/Users/genji/AppData/Roaming/uv/tools/graphifyy/Lib/site-packages/graphify/skill-codex.md` and its `skills/codex/references/` directory when running the full skill workflow. Project skill installation was blocked by filesystem permissions; this source and the CLI remain available without a second installation.
- The initial index uses the documented local AST workflow: `graphify extract . --code-only --no-cluster`, then `graphify cluster-only . --no-label`. It uses no LLM service. Configuration is in `.graphifyrc`; exclusions are in `.graphifyignore` and `.gitignore`.
- When `graphify-out/graph.json` exists, start code structure/dependency questions with `graphify query "<question>"`; use `graphify explain "User"`, `graphify path "<A>" "<B>"`, or `graphify affected "<symbol>"` as appropriate. Follow source locations to verify findings. Fall back to targeted source search when the graph lacks an answer.
- After code edits run `graphify update .`. For explicitly offline clustering use `graphify update . --no-cluster`, then `graphify cluster-only . --no-label`. Do not upload code or enable external semantic extraction without authorization.
- Keep secrets, credentials, environment files, dependencies, runtime storage, generated assets, and database files out of the index. Do not bypass exclusions to repair a sparse graph. Inspect new sensitive paths before rebuilding.
- This folder has no Git repository. No Git hooks were installed. Once a repository exists and hooks are inspected, the official `graphify hook install` appends its blocks while preserving existing hooks; verify with `graphify hook status`. Do not initialize Git, commit, push, or deploy as an implicit setup step.
- The generated graph is local and ignored by Git. `graphify-out/graph.json`, `graphify-out/GRAPH_REPORT.md`, and `graphify-out/graph.html` are the outputs to inspect.

## Testing setup requirements

The API skill at `.agents/skills/laravel-api-testing/SKILL.md` remains discoverable but is read-only in this environment. These project requirements supplement it and take precedence over its older conditional regression wording:

- Full `php artisan test` regression testing is mandatory after backend changes. If it cannot complete, report the exact command, observed failure/blocker, tests not executed, and next action. An incomplete run is not a pass.
- Before tests that may mutate data, run `php artisan test --filter=TestingDatabaseIsolationTest`. Its read-only check verifies effective PHPUnit configuration, PDO SQLite, every configured SQL connection, and `PRAGMA database_list`.
- `phpunit.xml` forces testing mode, SQLite `:memory:`, and an empty database URL. `tests/TestCase.php` rejects cached or unsafe configuration before providers boot, maps all configured SQL connection names to SQLite memory, and disables Redis connections. Preserve these guards. Re-audit explicit/dynamic connections and external side effects whenever introduced.
- Use Laravel HTTP Feature Tests in `tests/Feature/Api/` for actual implemented endpoints. Cover applicable authentication, authorization/roles, ownership, validation, JSON contracts, persistence, business rules, errors, duplicates, edge cases, and regressions. Report unimplemented endpoints and their coverage gaps.
- Never print secrets, access production databases, overwrite unrelated global configuration, or execute unreviewed installation scripts. Additional dependencies still require approval unless explicitly authorized in the task.

## Automated API Testing

Whenever creating, modifying, or fixing a backend endpoint,
use the following project skill:

.agents/skills/laravel-api-testing/SKILL.md

Read and follow the skill instructions before performing
API testing or backend validation.

### Mandatory Testing Workflow

1. Read the relevant PRD and API contract.
2. Inspect existing routes, controllers, models, services,
   middleware, policies, and validation rules.
3. Identify affected endpoints and business requirements.
4. Verify that the testing environment and database
   are completely isolated.
5. Create or update automated Laravel Feature Tests.
6. Use the existing PHPUnit or Pest testing framework.
7. Run targeted tests for the affected endpoints.
8. Analyse failed tests and identify their root causes.
9. Run regression tests for existing functionality.
10. Report the actual testing results.

### API Test Coverage

Test applicable scenarios, including:

- Successful requests.
- Authentication.
- Role-based authorization.
- Resource ownership.
- Request validation.
- Invalid or missing resources.
- JSON response structure.
- Database persistence.
- Business logic.
- Duplicate submissions.
- Relevant edge cases.
- Error handling.

### Testing Commands

Targeted testing:

    php artisan test --filter=TestClassName

API feature testing:

    php artisan test tests/Feature/Api

Full regression testing:

    php artisan test

Only run these commands after verifying database isolation.

### Database Safety

- Never run automated tests against production databases.
- Never run destructive testing against development databases.
- Verify the effective testing database configuration.
- Use isolated testing databases.
- Use factories and controlled test data.
- Fake external services where appropriate.
- Never expose credentials or secrets.

### Restrictions

- Do not use curl or Postman as the default API testing method.
- Do not modify business logic merely to make tests pass.
- Do not remove or weaken assertions to hide failures.
- Do not skip failed tests without justification.
- Do not claim tests passed without actual execution.
- Do not deploy or push changes without explicit permission.
- Do not install additional dependencies without approval.

### Testing Report

After completing backend testing, report:

- Endpoints tested.
- Test files created or modified.
- Total tests executed.
- Passed tests.
- Failed tests.
- Skipped tests.
- Root causes of failures.
- Remaining issues.
- Files affected by changes.

Backend tasks are not considered complete until the
required tests have been executed successfully or
remaining blockers have been explicitly documented.
