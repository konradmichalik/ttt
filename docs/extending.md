# Extending

Add your own attribute when the built-in ones do not cover a piece of global state.

## Write a custom attribute

Custom attributes are two small classes: a DTO implementing `TttAttribute` and an `AttributeHandler` (a public API with a backward-compatibility promise) that applies the state and returns a restorer closure. Handlers must be stateless: all captured state belongs into the closure.

```php
use KonradMichalik\Ttt\Attribute\TttAttribute;
use KonradMichalik\Ttt\Handler\AttributeHandler;

#[\Attribute(\Attribute::TARGET_CLASS | \Attribute::TARGET_METHOD | \Attribute::IS_REPEATABLE)]
final readonly class WithIniSetting implements TttAttribute
{
    public function __construct(public string $name, public string $value) {}
}

final class IniSettingHandler implements AttributeHandler
{
    public function supports(TttAttribute $attribute): bool
    {
        return $attribute instanceof WithIniSetting;
    }

    public function apply(TttAttribute $attribute): \Closure
    {
        assert($attribute instanceof WithIniSetting);
        $previous = ini_set($attribute->name, $attribute->value);
        if (false === $previous) {
            throw new \RuntimeException(sprintf('WithIniSetting: cannot set "%s".', $attribute->name), 1765600001);
        }

        return static function () use ($attribute, $previous): void {
            ini_set($attribute->name, $previous);
        };
    }
}
```

## Register custom handlers

Register custom handlers via a comma-separated `handlers` parameter on the bootstrap extension; there's no need to replace `TttExtension`:

```xml
<extensions>
    <bootstrap class="KonradMichalik\Ttt\TttExtension">
        <parameter name="handlers" value="Vendor\Ext\Tests\Sandbox\MyHandler,Vendor\Ext\Tests\Sandbox\OtherHandler" />
    </bootstrap>
</extensions>
```

Custom handlers run after the built-in ones and are created with `new`, so they need a constructor without arguments. A missing class or one that doesn't implement `AttributeHandler` fails fast with an actionable error naming the `handlers` parameter.

See [Non-goals](background.md#non-goals) for what's deliberately out of scope, and why.
