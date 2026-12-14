# Usage

How to register *ttt*, run tests under declared state and adopt it in an existing TYPO3 extension test suite. Every attribute and kit is listed in [Reference](reference.md).

## Register the extension

Register the extension once in your `phpunit.xml`:

```xml
<extensions>
    <bootstrap class="KonradMichalik\Ttt\TttExtension"/>
</extensions>
```

That's it: all *ttt* attributes now work in every test. Attributes can be placed on classes and methods (class level is applied first, including attributes of parent classes, method level merges on top). Most are repeatable; each reference page states its scope.

## Run one test under several states

To run one test under several states, put *ttt* attributes into PHPUnit's own data sets. Each attribute inside a data set applies only to the run of that data set:

```php
#[Test]
#[WithEnvVar('MY_EXT_DEBUG', '1')]
#[TestWith([new WithBackendUser(admin: true), true], 'admin')]
#[TestWith([new WithBackendUser(groups: [2]), false], 'editor')]
public function showsMaintenanceButton(WithBackendUser $user, bool $expected): void
{
    self::assertSame($expected, $this->subject->canShowMaintenanceButton());
}
```

- The test method has to accept the attribute as a parameter. PHPUnit 12+ fails the run with a warning when a data set has more values than the method has parameters.
- Class- and method-level attributes apply first, data set attributes afterwards, so they take precedence for the same state.
- Other values in the data set (like `$expected` above) are ignored by *ttt*. A data set may carry several attributes, as top-level values: attributes nested inside an array are not picked up.
- `#[DataProvider]` works the same way, for variants that don't fit into attribute arguments.
- Docblock `@testWith` annotations are not supported, and neither is process isolation (see [Process isolation](background.md#process-isolation)). PHPUnit 10.5 ignores the name argument of `#[TestWith]`.

## Change state mid-test

For imperative use (or mid-test changes) the same handlers are available as traits:

```php
use KonradMichalik\Ttt\Traits\ConfVarsSandbox;

final class HandlerTest extends TestCase
{
    use ConfVarsSandbox;

    #[Test]
    public function resolvesConfiguration(): void
    {
        $this->setTypo3ConfVars(['EXTCONF' => ['my_ext' => []]]);
        // ...
    }
}
```

The trait restores its state after every test through a PHPUnit `#[After]` hook, no `tearDown()` is needed.

## Adopt ttt in an extension

```bash
composer require --dev konradmichalik/ttt
```

During local development on the package itself (before the first Packagist release) via a path repository:

```json
"repositories": [
    { "type": "path", "url": "../ttt" }
],
"require-dev": {
    "konradmichalik/ttt": "@dev"
}
```

Register the extension once in the extension's PHPUnit configuration (e.g. `Tests/Build/UnitTests.xml` or `phpunit.xml`):

```xml
<extensions>
    <bootstrap class="KonradMichalik\Ttt\TttExtension"/>
</extensions>
```

**Important:** A functional suite that uses Terrarium attributes (for example `#[WithRecords]` or `#[WithTypo3ConfVars]`) needs `TttExtension` registered in its own PHPUnit configuration, otherwise the attributes are silently ignored. Functional tests keep running via `typo3/testing-framework`; Terrarium replaces nothing there and disturbs nothing there (the subscribers only react to tests carrying Terrarium attributes).

## Migrate hand-written state

Most attributes and kits have a "Migrating from hand-written code" section with the concrete before/after recipe:

- [`#[WithTypo3ConfVars]`](reference/with-typo3-conf-vars.md#migrating-from-hand-written-code): the most common pattern across the portfolio (233 occurrences), incl. the mid-test `ConfVarsSandbox` variant
- [`#[WithEnvVar]`](reference/with-env-var.md#migrating-from-hand-written-code): the `EnvVarSandbox` variant for functional test suites
- [`#[WithEnvironment]`](reference/with-environment.md#migrating-from-hand-written-code): the block duplicated 12× (letter-avatar, ai-mate, request-profiler, routing)
- [`#[InApplicationContext]`](reference/in-application-context.md#migrating-from-hand-written-code): replacing `DevelopmentContextTrait` (request-profiler)
- [`#[WithSingleton]`](reference/with-singleton.md#migrating-from-hand-written-code): replacing `setSingletonInstance`/`purgeInstances` (request-profiler and others)
- [`#[WithBackendUser]`](reference/with-backend-user.md#migrating-from-hand-written-code): replacing `BE_USER` mocks (environment-indicator, file-sync)
- [`#[FreezeTime]`](reference/freeze-time.md#migrating-from-hand-written-code): newly possible, no prior hand-written equivalent
- [`#[WithGlobal]`](reference/with-global.md#migrating-from-hand-written-code): arbitrary `$GLOBALS` entries beyond `TYPO3_CONF_VARS`
- [Request kit](reference/request-kit.md#migrating-from-hand-written-code): replacing hand-built `ServerRequest`s (routing: 54×, request-profiler: 20×), incl. site settings
- [Assertion kit](reference/assertion-kit.md#migrating-from-hand-written-code): replacing manual `json_decode()`/`assertSame()` (ai-mate MCP, routing OpenAPI, request-profiler artifacts)
- [Contract kit](reference/contract-kit.md#migrating-from-hand-written-code): replacing hand-written validation test series (environment-indicator: 58 modifier methods)
- [Fixture kit](reference/fixture-kit.md#migrating-from-hand-written-code): replacing `sys_get_temp_dir()` handling (ai-mate: 17×)

## Roll out across extensions

| Extension | Migrate first | Attributes/kits |
|---|---|---|
| **letter-avatar** (Pilot 1) | 5× `Environment::initialize`, 67 ConfVars spots | `WithEnvironment`, `WithTypo3ConfVars`, `ImageFixtures` |
| **request-profiler** (Pilot 2) | `DevelopmentContextTrait`, 12 singleton pairs | `InApplicationContext`, `WithSingleton`, `JsonAssertions` |
| environment-indicator | Modifier validation (58 methods), BE_USER stubs | `ConfigurationValidationContract`, `WithBackendUser`, `WithTypo3ConfVars` |
| ai-mate | Temp-path trait, MCP asserts, log fixtures | `WithEnvironment`, `JsonAssertions`, `LogFixtures` |
| routing | Request construction (54×) | `Requests`, `JsonAssertions` |
| dump-server | ConfVars, EnvVar flags | `WithTypo3ConfVars`, `WithEnvVar` |
| file-sync | BE_USER stubs | `WithBackendUser` |
| solr-dashboard-widgets | JSON fixtures | `JsonAssertions` |

Together the two pilots cover all attribute types. Only roll out broadly after they pass green (incl. a coverage diff against the phpcov baseline).

## Check an extension migration

1. phpcov baseline created before the migration.
1. All hand-written setUp/tearDown blocks for Terrarium-managed state removed.
1. Test suite green on the full matrix (PHP × PHPUnit × TYPO3 12/13/14).
1. Coverage diff against baseline: no losses.
1. Repo-local helper traits deleted where replaced by Terrarium (`WithTemporaryVarPath`, `DevelopmentContextTrait`, `CreatesTestImageTrait`, …).
