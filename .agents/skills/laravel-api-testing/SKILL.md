---
name: laravel-api-testing
description: Create, maintain, and run automated Laravel HTTP/API feature tests safely for the current repository. Use when implementing or changing an API endpoint, validating request/response contracts, authentication, authorisation, validation, database effects, and regressions without manual curl or Postman requests.
---

# Laravel API Testing (HAI+)

## Goal
Generate and execute reproducible Laravel API tests using the project's existing testing stack, without asking the developer to test endpoints manually via curl/Postman. The developer should be able to request tests for one endpoint, one feature, or the available API surface.

## Non-negotiable safety rules
1. Work from the current repository root. Read `AGENTS.md`, `DESIGN.md`, `composer.json`, `phpunit.xml` / `pest.php`, `tests/TestCase.php`, and relevant routes, controllers, Form Requests, policies, models, factories, migrations, and existing tests before editing.
2. **Never run tests or migrations against production, staging, the ordinary development database, or any database whose isolation is unverified.** Before running tests, inspect testing configuration (without printing secrets), ensure `APP_ENV=testing`, and confirm that the database is SQLite `:memory:` (when compatible) or an explicitly dedicated, disposable local testing database. A file named `.env.testing` alone is not enough to prove isolation. Stop and explain the blocker if isolation cannot be verified.
3. Do not execute `migrate:fresh`, `db:wipe`, `schema:drop`, `seed`, or equivalent destructive database commands outside a verified disposable test environment. Do not modify `.env`, production data, credentials, or server/VPS configuration.
4. Do not install packages, change database drivers, change endpoint behaviour, alter API contracts, or modify production code merely to make a test pass without explaining and obtaining approval. Tests should reflect documented/current requirements, not an invented API.
5. Never make manual HTTP requests with `curl`, Postman, or scripts pointed at live servers. Use Laravel's test client (`getJson`, `postJson`, `putJson`, `patchJson`, `deleteJson`) and the project's PHPUnit or Pest runner.
6. Avoid network and external side effects: mock/fake outgoing HTTP, mail, notifications, queues, events, file storage, and external payment/WhatsApp services as appropriate; assert expected interactions. Never make tests depend on real tokens or third-party availability.
7. Prefer minimal, focused edits and conform to existing naming, namespace, PHP version, conventions, and `AGENTS.md`. Do not create tests for endpoints that do not exist without flagging them as missing implementation.

## Workflow

### 1. Discover the actual API contract
- Examine `routes/api.php`, `routes/web.php`, registered route files and `bootstrap/app.php` (Laravel 11+ may not have API routes installed by default).
- Use `php artisan route:list --path=api` to discover registered API routes; if an endpoint is not under `/api`, inspect its actual route without guessing.
- For the requested endpoint, inspect middleware, authentication guard (e.g. Sanctum if installed), role/permission checks, Form Requests, resources/serialisers, status codes, database effects and relevant PRD/API spec if present.
- Make a short endpoint inventory: HTTP method, actual URI/route name, user role, valid payload, expected status/JSON structure, side effects, and failure conditions. Mark unspecified behaviour explicitly as a question/blocker rather than inventing it.

### 2. Preflight: verify test environment
- Check `phpunit.xml`, `tests/TestCase.php`, `.env.testing` if present (only relevant variable *names* and safe non-secret values), test bootstrap, config cache, and database connection used by the test process.
- Prefer SQLite in-memory **only if migrations and features support it**. Otherwise use an explicitly named dedicated local test database and verify it is not shared with development or production.
- If configuration is cached, contradictory, or unclear, report the risk and stop **before** running any test with database mutations.
- Make sure test factories, migrations, and required fixtures are available. Do not alter project-wide test config without approval.

### 3. Add endpoint tests
- Use existing PHPUnit or Pest style; normally create a focused file under `tests/Feature/Api/`, e.g. `tests/Feature/Api/ProgressApiTest.php`.
- Prefer `RefreshDatabase` and factories in verified isolated testing environments. Generate independent data per test, never depend on ordering or shared records.
- Cover relevant cases (do not blindly assert statuses unsupported by the implementation):
  1. Successful request: actual HTTP status, JSON structure/fields, relevant data or side effects.
  2. Anonymous request: `401` where authentication is required.
  3. Authenticated but unauthorised role/user: `403` or documented concealment behaviour; test cross-account / cross-KOL access.
  4. Bad payload / missing fields: `422`, field error keys, field types, length/range and business constraints.
  5. Missing resources: `404` when applicable.
  6. Duplicate/conflicting/invalid state: documented validation or conflict response and unchanged database state.
  7. List endpoints: pagination, ownership scoping, filters, ordering, and data shape where implemented.
  8. Write endpoints: `assertDatabaseHas`, `assertDatabaseMissing`, idempotency/duplicate effects, and rollback where relevant.
  9. Security/regression: IDOR, mass-assignment, privileges and rate limiting where configured.
- For HAI+ features, pay extra attention to KOL vs admin permissions, ownership of progress/check-ins, reward redemptions, points/leaderboard calculations, and endorsement management **only for features actually implemented**.
- Prefer `actingAs($user)` or the app's established Sanctum/token authentication test helper; never assume Sanctum is installed.
- Fake outbound calls, notifications, mail, queues, storage and external integrations before exercising endpoints.

### 4. Run tests, fix tests, explain product bugs
- First run the targeted file: `php artisan test tests/Feature/Api/SomeFeatureTest.php`.
- Re-run affected tests after corrections. Full `php artisan test` regression is mandatory; report an exact blocker if it cannot complete.
- Distinguish between (a) flawed test/fixture, (b) missing requirement, and (c) real backend bug. Do not silently weaken assertions or change endpoint contract to turn red into green.
- If a legitimate production-code fix is required, describe the root cause and proposed minimal patch and request approval before changing feature code (unless the user explicitly authorised implementation/fixes).
- If tests cannot be run, report exact command, relevant error, safety blocker, and a concrete next action. Do not say tests passed unless they actually ran and passed.

### 5. Mandatory sanitized API test logging
- Use the test-only PHPUnit extension and Laravel HTTP client instrumentation in `tests/Support/`. Never add production middleware for test logs.
- Before any mutating suite run `php artisan test --filter=TestingDatabaseIsolationTest`. All existing isolation guards remain mandatory. Preserve the disposable MySQL harness and its independent verification.
- Standard runner: `./scripts/api-test.ps1 -Scope Module -Module HaiRewardCatalogTest`, `-Scope Api`, `-Scope Regression`, or `-Scope MySql`. Module accepts a test class/name fragment, not an arbitrary shell command. Empty selections must fail.
- Every run emits actual timestamped JSONL records live to terminal and `storage/logs/api-testing/`. Records include test/scenario/module, HTTP method/registered route template/controller/authenticated role, sanitized request/response, status assertions, database assertions, observed write statements, duration and PHPUnit outcomes/counts.
- Status expectations come only from executed assertions. A request with no status assertion has `expected_status: null`; never infer expected success. Database assertion results come from the original constraints. Write statement counts are observations, not proof of committed business effects. Use `assertBusinessEffect()` for explicit business-effect checks; ordinary PHPUnit assertions still contribute to actual totals.
- HTTP endpoint coverage counts observed registered method/template pairs, not business-rule or branch coverage. Unmatched/malformed paths do not earn endpoint coverage. Non-HTTP and service/concurrency tests must never be reported as HTTP requests. MySQL worker status numbers are service outcomes, not HTTP responses.
- Never persist raw PHPUnit transcripts, SQL/bindings, headers, cookies, credentials, tokens, voucher/referral codes, identifiers, signed URLs, health data, PII, uploaded bytes, free text, exception messages or traces. Logger uses a deny-by-default field/value allowlist, masks URI parameters/query strings, omits non-JSON bodies, and redacts failure/skip free text. Read source locally to investigate failures; do not bypass redaction for debugging.
- Use the PowerShell runner for sanitized terminal output: it sets `PAO_DISABLE=true` only for child processes, uses PHPUnit `--no-output`, and restores the prior environment. Native Pao/PHPUnit failure printers used outside this runner can expose fixture values even when the JSONL logger is safe; never save their raw transcripts. Direct `php artisan test` remains the mandatory regression command, but do not publish its native failure details.
- Verify logger behavior with sanitizer and subprocess fixtures covering real failed assertions, skips and status mismatches. Preserve original exceptions and runner exit codes. Report actual endpoint coverage, tests/assertions/duration, logs, remaining gaps and blockers; a log file alone is not proof of a pass.
- Full `php artisan test` regression is mandatory after backend/testing changes, not conditional on feasibility. If blocked, report the exact command, failure, unexecuted tests and next action.

### 6. Report completion
Return a short, factual report containing:
- Endpoints/methods tested and their real paths.
- New/modified test file paths and number of test cases/assertions if provided by the runner.
- Commands actually executed and their pass/fail/skip status.
- Any test-environment blockers, uncovered scenarios, and genuine backend issues.
- Whether only tests were modified or backend code was also changed, including why.

## Default request interpretation
- "Test endpoint X" = inspect actual implementation, generate/adjust automated tests for X, verify isolation, run targeted tests, and report.
- "Test all API" = inventory and prioritise existing API endpoints; add missing tests feature-by-feature; run the feasible suite. Do not promise comprehensive coverage when not all endpoints exist or are specified.
- "Check regression" = run existing relevant automated tests (after safety preflight), add coverage only if a gap is evident.

## Example Codex task
"Use $laravel-api-testing. Inspect the existing HAI+ progress API and its documented contract. Verify that tests will use an isolated database, add PHPUnit/Pest HTTP feature tests for success, validation, auth, role access, and ownership, then run the targeted suite. Do not use curl or real external APIs. Report actual test results and blockers."
