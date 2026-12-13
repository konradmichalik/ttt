# Documentation index

## Concepts

- [Lifecycle](background.md): how attribute application and restoration are wired into PHPUnit's event sequence
- [Why an extension instead of `tearDown()`?](background.md): why restoration is driven by PHPUnit's event system instead of hand-written cleanup
- [Why not `#[BackupGlobals]`?](background.md): how Terrarium's per-attribute sandboxing differs from PHPUnit's built-in globals backup
- [Without the extension](usage.md): imperative traits for mid-test state changes
- [PHPStan rule](reference/phpstan-rule.md): points direct global state changes in tests to the matching attribute

## Attributes

- [`#[WithTypo3ConfVars]`](reference/with-typo3-conf-vars.md): deep-merges configuration into `$GLOBALS['TYPO3_CONF_VARS']`
- [`#[WithTca]`](reference/with-tca.md): deep-merges configuration into `$GLOBALS['TCA'][$table]`
- [`#[WithGlobal]`](reference/with-global.md): sets an arbitrary `$GLOBALS` entry
- [`#[WithSuperglobal]`](reference/with-superglobal.md): sets a single key of `$_SERVER`, `$_GET`, `$_POST` or `$_ENV`
- [`#[WithEnvVar]`](reference/with-env-var.md): sets an environment variable across `putenv()`, `$_ENV` and `$_SERVER`
- [`#[WithEnvironment]`](reference/with-environment.md): bootstraps TYPO3's `Environment` for a single test
- [`#[InApplicationContext]`](reference/in-application-context.md): switches the TYPO3 application context for one test
- [`#[WithSingleton]`](reference/with-singleton.md): registers a singleton via `GeneralUtility`
- [`#[WithBackendUser]`](reference/with-backend-user.md): provides a lightweight `$GLOBALS['BE_USER']` stub
- [`#[WithFrontendUser]`](reference/with-frontend-user.md): provides a lightweight `$GLOBALS['FE_USER']` stub
- [`#[FreezeTime]`](reference/freeze-time.md): pins the `Context` date aspect and the legacy execution time globals
- [`#[InTimeZone]`](reference/in-time-zone.md): sets the default timezone for the duration of a test
- [`#[InLocale]`](reference/in-locale.md): sets the locale for a given category
- [`#[WithStaticProperty]`](reference/with-static-property.md): generic escape hatch for sandboxing any static property via reflection
- [`#[WithInstance]`](reference/with-instance.md): queues a fake for the next `GeneralUtility::makeInstance()` call
- [`#[WithRecords]`](reference/with-records.md): creates records through a factory and deletes them after the test

## Kits

- [Request kit](reference/request-kit.md): fluent builder for TYPO3 `ServerRequest` objects
- [Assertion kit](reference/assertion-kit.md): dot-path based JSON assertions
- [Contract kit](reference/contract-kit.md): generates violation-case tests from a `validateConfiguration()`-style contract
- [Factory kit](reference/factory-kit.md): TCA-aware record factories and `#[WithRecords]` for functional tests
- [Fixture kit](reference/fixture-kit.md): disposable test fixtures (images, log files)
- [Object builder](reference/object-builder.md): constructs an instance without calling its constructor, injecting properties via reflection

## Guides

- [Using ttt in your own TYPO3 extensions](usage.md): migration guide, rollout order and gotchas for adopting Terrarium in existing test suites
- [Non-goals](background.md): what's deliberately out of scope, and why
