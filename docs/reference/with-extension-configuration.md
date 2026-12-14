[Docs](../README.md) › [Reference](../reference.md) › `#[WithExtensionConfiguration]`

# [`#[WithExtensionConfiguration]`](../../src/Attribute/WithExtensionConfiguration.php)

Deep-merges the given settings into `$GLOBALS['TYPO3_CONF_VARS']['EXTENSIONS'][$extension]`, which is where `ExtensionConfiguration::get()` reads from, and restores the previous state afterwards. Shorthand for the matching [`#[WithTypo3ConfVars]`](with-typo3-conf-vars.md), with the same merge and restore behaviour.

Scope: Class and Method level; Repeatable.

Requires `typo3/cms-core`.

## Example

```php
#[WithExtensionConfiguration('typo3_routing', ['trailingSlash' => '1'])]
public function matchesWithTrailingSlash(): void
{
    $matcher = new RouteMatcher($this->registry(), new ExtensionConfiguration(), $this->scope());
}
```

<details>
<summary>More examples</summary>

### Several settings and a method-level override

Method-level attributes merge on top of class-level ones, so a single method can change one setting:

```php
#[WithExtensionConfiguration('typo3_routing', ['trailingSlash' => '1', 'mode' => 'strict'])]
final class RouteMatcherTest extends TestCase
{
    #[Test]
    #[WithExtensionConfiguration('typo3_routing', ['trailingSlash' => '0'])]
    public function matchesWithoutTrailingSlash(): void {}
}
```

### Clearing a key with the sentinel

The configuration is merged like in `#[WithTypo3ConfVars]`, so a key can be removed with the sentinel:

```php
use KonradMichalik\Ttt\Attribute\Typo3ConfVarsSentinel;

#[WithExtensionConfiguration('typo3_routing', ['trailingSlash' => Typo3ConfVarsSentinel::Unset])]
public function behavesAsIfTheKeyWasNeverSet(): void {}
```

### Extension or key that is not configured

The attribute only adds configuration, so every key the subject reads has to be provided. For an extension without an entry or a key that is not set, `ExtensionConfiguration::get()` tries to synchronise with the package manager first, which needs a bootstrapped TYPO3: in a plain unit test it fails with an `ArgumentCountError` from `PackageManager` instead of the documented `ExtensionConfigurationExtensionNotConfiguredException` or `ExtensionConfigurationPathDoesNotExistException` (checked against TYPO3 14.3.5). Keep a mock that throws the exception for this case.

</details>

## Migrating from hand-written code

**Before:**

```php
$configuration = $this->createMock(ExtensionConfiguration::class);
$configuration->method('get')->willReturn('1');
$matcher = new RouteMatcher($this->registry(), $configuration, $this->scope());
```

**After:**

```php
#[Test]
#[WithExtensionConfiguration('typo3_routing', ['trailingSlash' => '1'])]
public function matchesWithTrailingSlash(): void
{
    $matcher = new RouteMatcher($this->registry(), new ExtensionConfiguration(), $this->scope());
}
```

The mock returns the same value for every key, so a test cannot tell whether the subject read the right key. With the attribute, each key carries its own value.
