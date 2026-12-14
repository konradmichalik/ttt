[Docs](../README.md) › [Reference](../reference.md) › Fixture kit

# Fixture kit

Disposable test fixtures: [`ImageFixtures`](../../src/Fixture/ImageFixtures.php) creates GD-generated PNGs, [`LogFixtures`](../../src/Fixture/LogFixtures.php) writes line-based log files, [`JsonResponseFixture`](../../src/Fixture/JsonResponseFixture.php) builds a PSR-7 JSON response (requires `typo3/cms-core`), [`TempDirectory`](../../src/Fixture/TempDirectory.php) is a private temporary directory that is removed after the test.

## Example

```php
$png = ImageFixtures::createPng(64, 64);          // disposable GD test image, removed after the test
LogFixtures::write($path, ['line one', 'line two']);
$response = JsonResponseFixture::create(['numFound' => 3]);   // PSR-7 response, status 200

$dir = TempDirectory::create('translation-validator');       // removed after the test
$dir->write('Resources/Private/Language/locallang.xlf', $xliff);
$dir->path();                                                 // absolute path
```

<details>
<summary>More examples</summary>

### Custom color and destination path

Without `path` the PNG is written as `image.png` into its own [`TempDirectory`](#temporary-directory) and removed after the test, which requires `TttExtension` to be registered (otherwise call `TempDirectory::removeAll()`). The same lifetime rules as for `TempDirectory` apply, see below: create the image inside the test or `setUp()`, not in `setUpBeforeClass()`, and call `TempDirectory::removeAll()` yourself in tests running in a separate process. A file at an explicit path is left to you.

```php
$png = ImageFixtures::createPng(width: 32, height: 32, rgb: [255, 0, 0], path: '/tmp/fixture.png');
```

### Log fixture with a nested destination directory

```php
LogFixtures::write('/tmp/logs/nested/app.log', ['[INFO] started', '[ERROR] failed']);
// Intermediate directories are created automatically.
```

### JSON response with a status code

```php
$response = JsonResponseFixture::create(['error' => 'unavailable'], 503);
```

### Temporary directory

```php
$dir = TempDirectory::create('translation-validator');   // 0700, below sys_get_temp_dir()
$dir->mkdir('Configuration');                            // empty directory
$dir->write('Resources/Private/Language/locallang.xlf', $xliff);   // creates parent directories
$dir->remove();                                          // optional, idempotent
```

Paths passed to `write()` and `mkdir()` must be relative, without backslashes and without `..` segments, otherwise an `InvalidArgumentException` is thrown. The check is lexical: a symlink you create inside the directory yourself is followed. Removal never follows symlinks: a link is unlinked, never its target.

Cleanup runs when PHPUnit emits `Test\Finished`, through the same extension that restores attributes, so no `tearDown()` is needed and a failing test cannot skip it. This requires `TttExtension` to be registered in the PHPUnit configuration, like every attribute. Without it, call `remove()` yourself.

Two limits follow from that: every directory is removed after the **next** test that finishes, so create it inside the test or `setUp()`, never in `setUpBeforeClass()` or a static property. And tests that run in a separate process (`#[RunInSeparateProcess]`, `processIsolation="true"`) are not cleaned up, because PHPUnit emits the event in the parent process: call `remove()` in such tests.

</details>

## Migrating from hand-written code

Temp directories for `Environment` purposes are handled by [`#[WithEnvironment]`](with-environment.md) (incl. cleanup). For log and image fixtures, replace hand-rolled "create test image"/"write log" helpers with:

```php
use KonradMichalik\Ttt\Fixture\{ImageFixtures, LogFixtures};

$png = ImageFixtures::createPng(64, 64);
LogFixtures::write($logPath, ['[2026-07-14] ERROR foo']);
```

Hand-written temporary directories (`sys_get_temp_dir()`/`tempnam()`, a private `removeDirectory()` and a `tearDown()` that removes it) become:

**Before:**

```php
private string $dir;

protected function setUp(): void
{
    $this->dir = sys_get_temp_dir().'/translation-validator-'.uniqid();
    mkdir($this->dir.'/Resources', 0777, true);
    file_put_contents($this->dir.'/Resources/locallang.xlf', $xliff);
}

protected function tearDown(): void
{
    $this->removeDirectory($this->dir);
}
```

**After:**

```php
use KonradMichalik\Ttt\Fixture\TempDirectory;

$dir = TempDirectory::create('translation-validator');
$dir->write('Resources/locallang.xlf', $xliff);
```
