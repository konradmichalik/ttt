# Reference

Every attribute, every kit and the PHPStan rule, one page each. Attributes go on test classes and methods once the extension is [registered](usage.md#register-the-extension).

## Attributes

| Attribute | Purpose |
| --- | --- |
| [`#[FreezeTime]`](reference/freeze-time.md) | Pins the `Context` date aspect and the legacy execution time globals |
| [`#[InApplicationContext]`](reference/in-application-context.md) | Switches the TYPO3 application context for one test |
| [`#[InLocale]`](reference/in-locale.md) | Sets the locale for a given category |
| [`#[InTimeZone]`](reference/in-time-zone.md) | Sets the default timezone for the duration of a test |
| [`#[WithBackendUser]`](reference/with-backend-user.md) | Provides a lightweight `$GLOBALS['BE_USER']` stub |
| [`#[WithCache]`](reference/with-cache.md) | Registers a `CacheManager` cache configuration (defaults to `"runtime"`) and restores the previous configuration |
| [`#[WithEnvVar]`](reference/with-env-var.md) | Sets an environment variable across `putenv()`, `$_ENV` and `$_SERVER` |
| [`#[WithEnvironment]`](reference/with-environment.md) | Bootstraps TYPO3's `Environment` for a single test |
| [`#[WithExtensionConfiguration]`](reference/with-extension-configuration.md) | Deep-merges settings into `$GLOBALS['TYPO3_CONF_VARS']['EXTENSIONS'][$extension]` |
| [`#[WithFrontendUser]`](reference/with-frontend-user.md) | Provides a lightweight `$GLOBALS['FE_USER']` stub |
| [`#[WithGlobal]`](reference/with-global.md) | Sets an arbitrary `$GLOBALS` entry |
| [`#[WithInstance]`](reference/with-instance.md) | Queues a fake for the next `GeneralUtility::makeInstance()` call |
| [`#[WithRecords]`](reference/with-records.md) | Creates records through a factory and deletes them after the test |
| [`#[WithSingleton]`](reference/with-singleton.md) | Registers a singleton via `GeneralUtility` |
| [`#[WithStaticProperty]`](reference/with-static-property.md) | Generic escape hatch for sandboxing any static property via reflection |
| [`#[WithSuperglobal]`](reference/with-superglobal.md) | Sets a single key of `$_SERVER`, `$_GET`, `$_POST` or `$_ENV` |
| [`#[WithTca]`](reference/with-tca.md) | Deep-merges configuration into `$GLOBALS['TCA'][$table]` |
| [`#[WithTypo3ConfVars]`](reference/with-typo3-conf-vars.md) | Deep-merges configuration into `$GLOBALS['TYPO3_CONF_VARS']` |

## Kits

| Kit | Purpose |
| --- | --- |
| [Request kit](reference/request-kit.md) | Fluent builder for TYPO3 `ServerRequest` objects |
| [Assertion kit](reference/assertion-kit.md) | Dot-path based JSON assertions |
| [Contract kit](reference/contract-kit.md) | Generates violation-case tests from a `validateConfiguration()`-style contract |
| [Factory kit](reference/factory-kit.md) | TCA-aware record factories and `#[WithRecords]` for functional tests |
| [Fixture kit](reference/fixture-kit.md) | Disposable test fixtures (images, log files, JSON responses, temporary directories) |
| [Object builder](reference/object-builder.md) | Constructs an instance without calling its constructor, injecting properties via reflection |

## PHPStan rule

[Direct global state in tests](reference/phpstan-rule.md): points direct global state changes in tests to the matching attribute.
