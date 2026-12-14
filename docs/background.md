# Background

How *ttt* applies and restores state, why it works this way, and what it deliberately leaves out.

## Lifecycle

```text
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

`setUp()` never observes Terrarium-managed state; `tearDown()` still does, since restoration runs after it. By then, though, the test's result is already determined, so nothing an attribute does in `tearDown()` can affect a passed/failed outcome. If `setUp()` needs to see sandboxed state, apply it imperatively instead: see [Change state mid-test](usage.md#change-state-mid-test).

## Failing handlers

If a handler throws while attributes are applied, Terrarium rolls back every attribute applied so far and rethrows. PHPUnit reports the exception as a runner warning and still runs the test body, now without any Terrarium state. Do not disable `failOnPhpunitWarning`, otherwise the failure goes unnoticed.

## Process isolation

With `#[RunInSeparateProcess]`, `#[RunTestsInSeparateProcesses]` or `processIsolation="true"`, PHPUnit runs the test body in a child process and forwards its events to the parent afterwards. Terrarium receives `Test\Prepared` in the parent, after the test body already finished, so attributes cannot take effect there.

Instead of silently running the test without its declared state, Terrarium reports every attributed test under process isolation as a PHPUnit warning (`Terrarium attributes on ... have no effect under process isolation`). Tests without Terrarium attributes are unaffected. When a test needs process isolation, apply the state imperatively inside the test body, which runs in the child: see [Change state mid-test](usage.md#change-state-mid-test).

## Parallel execution

`#[WithEnvVar]` (`putenv()`/`$_ENV`/`$_SERVER`) and any attribute touching process-global PHP state (e.g. `#[InTimeZone]` and `#[InLocale]` via `date_default_timezone_set()`/`setlocale()`) mutate state shared by the whole PHP process, not per-test state. Safe under `paratest` (one process per worker), unsafe under any runner that shares a process across tests running concurrently. This is a known constraint of process-global PHP APIs, not something Terrarium can work around.

## Why an extension instead of `tearDown()`?

The restore logic is driven by PHPUnit's event system (`Test\Finished` fires for **every** test, regardless of outcome). Hand-written `tearDown()` cleanup can be skipped by hard errors and leak state into subsequent tests: Terrarium can't.

See [Lifecycle](#lifecycle) for how attribute application and restoration are wired into PHPUnit's event sequence.

## Why not `#[BackupGlobals]`?

PHPUnit's built-in `#[BackupGlobals(true)]` already snapshots and restores `$GLOBALS`. Terrarium is a different tool for a different granularity:

| | `#[BackupGlobals(true)]` | Terrarium |
|---|---|---|
| Granularity | The entire `$GLOBALS` superglobal | Per-attribute: exactly the keys you declare |
| Merge semantics | Full snapshot/restore, no merging | Deep merge on top of the existing value |
| `putenv()` / `$_ENV` / `$_SERVER` | Not covered | `#[WithEnvVar]` restores all three channels |
| Non-serializable values | `$GLOBALS` must be serializable for the snapshot to work | Any object reference works, nothing is serialized |
| Cost | Serializes/deserializes all of `$GLOBALS` per test | Only touches the keys the attribute declares |

Use `#[BackupGlobals(true)]` when you genuinely don't know what a test might touch. Use Terrarium's attributes when you know exactly which keys matter, which is the common case for TYPO3 extension tests.

## Non-goals

Terrarium deliberately does not attempt the following. Written down once so the reasoning doesn't have to be re-litigated across future issues and PRs.

- **`#[Retry(n)]`**: no test re-execution API exists for PHPUnit extensions to hook into.
- **Inline data-provider attributes**: superseded by PHPUnit's native `#[TestWith]` / `#[TestWithJson]`; duplicating that is pure overlap.
- **`Requires*` / `Forbids*` attributes**: already covered by [`eliashaeussler/phpunit-attributes`](https://github.com/eliashaeussler/phpunit-attributes); Terrarium doesn't duplicate it.
- **Constant/function monkey-patching**: would require Runkit7, which isn't a realistic dependency for a testing toolbox.
- **`#[MockService]` with expectations**: attribute arguments must be constant expressions; a mock carrying behavioral expectations (`expects()`, `willReturn()`, ...) cannot be expressed as one.
- **Runtime container service replacement in functional tests**: Symfony containers are compiled and frozen by the time a functional test runs; `#[WithSingleton]`-style replacement isn't available there. See also the `FunctionalTestCaseGuard` in `#[WithEnvironment]`/`#[InApplicationContext]`.
- **Attributes needing the test instance (`$this`)**: the `AttributeHandler` contract only ever receives the attribute DTO, by design (handlers are stateless and reusable independent of any specific test class). An attribute that needs the running test instance itself can't be expressed through this contract.
- **Attributes under process isolation**: PHPUnit forwards a child process's events to the parent only after the test body ran, so there is no point at which an extension could apply state inside the child. Terrarium fails loudly instead, see [Process isolation](#process-isolation).
- **A `ConnectionPool` / `QueryBuilder` fake**: a different order of complexity than everything else in this package; if it's ever built, it belongs in a separate package, not bolted onto Terrarium.

## Gotchas and limits

- **Restore guarantee:** driven by PHPUnit's `Test\Finished` event, which fires for every test, including failures and errors. Custom tearDowns for Terrarium-managed state are unnecessary and should be deleted when migrating (a double restore is harmless, but dead code).
- **Order:** class attributes are applied before method attributes, restore runs LIFO. `#[WithEnvironment]` on the class + `#[InApplicationContext]` on the method is therefore the correct combination.
- **Environment limitation:** if the Environment was *not* initialized before the test, it stays initialized afterwards (typed static properties cannot be de-initialized). In suites that rely entirely on `#[WithEnvironment]` this is irrelevant; mixed suites should not contain tests that depend on an *un*initialized Environment.
- **getenv caveat:** `#[WithEnvVar]` affects per-request evaluations. `getenv()` calls evaluated at cache-build time (keyword `ext_localconf.php`) are not reached; this is known behavior from request-profiler.
- **Unsetting an env var:** `#[WithEnvVar('NAME', null)]` (or the value argument omitted) unsets the variable across `putenv()`, `$_ENV` and `$_SERVER` instead of setting it, and restores whatever value (or absence) existed before. Use it to test behavior when a variable is *not* present.
- **Functional tests:** leave untouched. Terrarium is the unit sandbox; DB fixtures, extension loading and `FunctionalTestCase` remain the domain of typo3/testing-framework.
- **`#[WithTypo3ConfVars]` on `FunctionalTestCase`:** the attribute applies via PHPUnit's `Test\Prepared` event, which fires *after* `setUp()` (and any `#[Before]`/`#[PreCondition]` hooks) and immediately before the test method body. This means it now survives `FunctionalTestCase::setUp()` reloading `$GLOBALS['TYPO3_CONF_VARS']` from the bootstrapped configuration; the attribute's merge is applied on top, after that reload. Attributes that are structurally incompatible with `FunctionalTestCase` (`#[WithEnvironment]`, `#[InApplicationContext]`) still fail loudly instead. If you need state visible *inside* `setUp()` itself, use the imperative `ConfVarsSandbox` trait instead.
- **Attribute instances:** `new` in attribute arguments (for `WithSingleton`) requires PHP ≥ 8.1, which is given everywhere in the portfolio.
- **Mid-test changes:** attributes take effect after `setUp()` (and before the test body), not during it. If you need to change state *during* the test (including from within `setUp()` itself), use the traits (`ConfVarsSandbox`, `ApplicationContextSwitcher`) instead of the attributes.
- **`TempDirectory` lifetime:** directories are removed after the next test that finishes (`Test\Finished`), so they must be created inside a test or `setUp()`. In tests running in a separate process the parent never sees them: call `remove()` there.
- **`Requests`/`RequestBuilder` and `normalizedParams`:** once the `Environment` is initialized, errors while deriving `normalizedParams` (for example a malformed `$GLOBALS['TYPO3_CONF_VARS']['SYS']`) are no longer swallowed.
- **`Requests`/`RequestBuilder` without an initialized Environment:** `normalizedParams` is derived via `NormalizedParams::createFromRequest()`, which requires TYPO3's `Environment` to be initialized (e.g. via `#[WithEnvironment]`). If it is not, the attribute is silently omitted rather than throwing, equivalent to calling `->withoutNormalizedParams()` explicitly.

## Security and performance

**Security hardening in the package (v0.1.x):**

- The cleanup of temporary directories (`#[WithEnvironment]` project roots and [`TempDirectory`](reference/fixture-kit.md)) follows **no symlinks**: links are removed instead of recursing into their target. A test that (even accidentally) creates a symlink into the repo therefore cannot cause data loss outside the sandbox.
- Temporary paths use `random_bytes` instead of predictable `uniqid`; if the computed path unexpectedly already exists (pre-creation/symlink race in shared `/tmp` environments), the handler aborts with an exception instead of adopting the foreign path.
- Directories are created with `0700` instead of `0777`; a failed `mkdir` throws instead of silently continuing.
- `#[WithEnvVar]` validates the variable name (`[A-Za-z_][A-Za-z0-9_]*`), so there is no `=`-injection vector via `putenv()`.

**Deliberately accepted limits (dev-only threat model):**

- Attributes are developer code: class strings in `#[WithSingleton]` and date strings in `#[FreezeTime]` are not sandboxed further: whoever writes test code runs code anyway.
- The `\assert()` type narrowings in the handlers are belt-and-braces behind the registry's `supports()` guard; with assertions disabled, the type check of the respective TYPO3 API (e.g. `setSingletonInstance`) still applies.

**Performance:**

- The attribute resolution (reflection) runs for *every* test and is therefore memoized: per class resp. per class+method it reflects exactly once; repeat runs (DataProvider cases!) only hit the cache. Only the `ReflectionAttribute` objects are cached; attribute instances are created per test, so object arguments are never shared between tests.
- Tests without Terrarium attributes cost one cache lookup plus an empty restore call per test, in the microsecond range, no measurable suite overhead.
- The most expensive handler is `#[WithEnvironment]` (mkdir/rmdir per test). For I/O-sensitive huge classes, use it sparingly at class level; an optional class scope is planned as a later extension.
