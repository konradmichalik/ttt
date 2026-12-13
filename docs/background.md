# Lifecycle

```
setUp() (+ #[Before]/#[PreCondition] hooks)
    ↓
attributes applied            (PHPUnit\Event\Test\Prepared: class, method, then data set)
    ↓
test method body
    ↓
tearDown() (+ #[After] hooks), attribute state still active
    ↓
attributes restored            (PHPUnit\Event\Test\Finished, fires even on failure/error)
```

`setUp()` never observes Terrarium-managed state; `tearDown()` still does, since restoration runs after it. By then, though, the test's result is already determined, so nothing an attribute does in `tearDown()` can affect a passed/failed outcome. If `setUp()` needs to see sandboxed state, apply it imperatively instead: see [`docs/without-extension.md`](usage.md).

## Failing handlers

If a handler throws while attributes are applied, Terrarium rolls back every attribute applied so far and rethrows. PHPUnit reports the exception as a runner warning and still runs the test body, now without any Terrarium state. Do not disable `failOnPhpunitWarning`, otherwise the failure goes unnoticed.

## Process isolation

With `#[RunInSeparateProcess]`, `#[RunTestsInSeparateProcesses]` or `processIsolation="true"`, PHPUnit runs the test body in a child process and forwards its events to the parent afterwards. Terrarium receives `Test\Prepared` in the parent, after the test body already finished, so attributes cannot take effect there.

Instead of silently running the test without its declared state, Terrarium reports every attributed test under process isolation as a PHPUnit warning (`Terrarium attributes on ... have no effect under process isolation`). Tests without Terrarium attributes are unaffected. When a test needs process isolation, apply the state imperatively inside the test body, which runs in the child: see [`docs/without-extension.md`](usage.md).

## Parallel execution

`#[WithEnvVar]` (`putenv()`/`$_ENV`/`$_SERVER`) and any attribute touching process-global PHP state (e.g. a future timezone/locale attribute via `date_default_timezone_set()`/`setlocale()`) mutate state shared by the whole PHP process, not per-test state. Safe under `paratest` (one process per worker), unsafe under any runner that shares a process across tests running concurrently. This is a known constraint of process-global PHP APIs, not something Terrarium can work around.

# Why an extension instead of `tearDown()`?

The restore logic is driven by PHPUnit's event system (`Test\Finished` fires for **every** test, regardless of outcome). Hand-written `tearDown()` cleanup can be skipped by hard errors and leak state into subsequent tests: Terrarium can't.

See [`docs/lifecycle.md`](background.md) for how attribute application and restoration are wired into PHPUnit's event sequence.

# Why not `#[BackupGlobals]`?

PHPUnit's built-in `#[BackupGlobals(true)]` already snapshots and restores `$GLOBALS`. Terrarium is a different tool for a different granularity:

| | `#[BackupGlobals(true)]` | Terrarium |
|---|---|---|
| Granularity | The entire `$GLOBALS` superglobal | Per-attribute: exactly the keys you declare |
| Merge semantics | Full snapshot/restore, no merging | Deep merge on top of the existing value |
| `putenv()` / `$_ENV` / `$_SERVER` | Not covered | `#[WithEnvVar]` restores all three channels |
| Non-serializable values | `$GLOBALS` must be serializable for the snapshot to work | Any object reference works, nothing is serialized |
| Cost | Serializes/deserializes all of `$GLOBALS` per test | Only touches the keys the attribute declares |

Use `#[BackupGlobals(true)]` when you genuinely don't know what a test might touch. Use Terrarium's attributes when you know exactly which keys matter, which is the common case for TYPO3 extension tests.

# Non-goals

Terrarium deliberately does not attempt the following. Written down once so the reasoning doesn't have to be re-litigated across future issues and PRs.

- **`#[Retry(n)]`** — no test re-execution API exists for PHPUnit extensions to hook into.
- **Inline data-provider attributes** — superseded by PHPUnit's native `#[TestWith]` / `#[TestWithJson]`; duplicating that is pure overlap.
- **`Requires*` / `Forbids*` attributes** — already covered by [`eliashaeussler/phpunit-attributes`](https://github.com/eliashaeussler/phpunit-attributes); Terrarium doesn't duplicate it.
- **Constant/function monkey-patching** — would require Runkit7, which isn't a realistic dependency for a testing toolbox.
- **`#[MockService]` with expectations** — attribute arguments must be constant expressions; a mock carrying behavioral expectations (`expects()`, `willReturn()`, ...) cannot be expressed as one.
- **Runtime container service replacement in functional tests** — Symfony containers are compiled and frozen by the time a functional test runs; `#[WithSingleton]`-style replacement isn't available there. See also the `FunctionalTestCaseGuard` in `#[WithEnvironment]`/`#[InApplicationContext]`.
- **Attributes needing the test instance (`$this`)** — the `AttributeHandler` contract only ever receives the attribute DTO, by design (handlers are stateless and reusable independent of any specific test class). An attribute that needs the running test instance itself can't be expressed through this contract.
- **Attributes under process isolation**: PHPUnit forwards a child process's events to the parent only after the test body ran, so there is no point at which an extension could apply state inside the child. Terrarium fails loudly instead, see [`docs/lifecycle.md`](background.md#process-isolation).
- **A `ConnectionPool` / `QueryBuilder` fake** — a different order of complexity than everything else in this package; if it's ever built, it belongs in a separate package, not bolted onto Terrarium.
