<?php

declare(strict_types=1);

/*
 * This file is part of the "ttt" Composer package.
 *
 * (c) Konrad Michalik <hej@konradmichalik.dev>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace KonradMichalik\Ttt\Tests\Http;

use KonradMichalik\Ttt\Attribute\{WithEnvironment, WithGlobal};
use KonradMichalik\Ttt\Http\{RequestBuilder, Requests};
use PHPUnit\Framework\Attributes\{CoversClass, DataProvider, RunInSeparateProcess, Test};
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ServerRequestInterface;
use ReflectionClass;
use Throwable;
use TypeError;
use TYPO3\CMS\Core\Http\NormalizedParams;
use TYPO3\CMS\Core\Site\Entity\Site;

/**
 * RequestBuilderTest.
 *
 * @author Konrad Michalik <hej@konradmichalik.dev>
 * @license GPL-3.0-or-later
 */
#[CoversClass(RequestBuilder::class)]
#[CoversClass(Requests::class)]
final class RequestBuilderTest extends TestCase
{
    #[Test]
    #[WithEnvironment]
    public function buildsRequestWithMethodUriAndNormalizedParams(): void
    {
        $request = Requests::get('https://example.com/api/count')
            ->withRemoteAddress('10.0.0.1')
            ->build();

        self::assertSame('GET', $request->getMethod());
        self::assertSame('/api/count', $request->getUri()->getPath());

        $normalizedParams = $request->getAttribute('normalizedParams');
        self::assertInstanceOf(NormalizedParams::class, $normalizedParams);
        self::assertSame('10.0.0.1', $normalizedParams->getRemoteAddress());
    }

    #[Test]
    public function buildsJsonBodyWithContentTypeHeader(): void
    {
        $request = Requests::post('/api/items')
            ->withJsonBody(['title' => 'Terrarium'])
            ->build();

        self::assertSame('application/json', $request->getHeaderLine('Content-Type'));
        self::assertSame('{"title":"Terrarium"}', (string) $request->getBody());
    }

    #[Test]
    public function appliesQueryParamsParsedBodyAndAttributes(): void
    {
        $request = Requests::put('/api/items/1')
            ->withQueryParams(['force' => '1'])
            ->withParsedBody(['title' => 'Updated'])
            ->withAttribute('custom', 'value')
            ->withoutNormalizedParams()
            ->build();

        self::assertSame(['force' => '1'], $request->getQueryParams());
        self::assertSame(['title' => 'Updated'], $request->getParsedBody());
        self::assertSame('value', $request->getAttribute('custom'));
        self::assertNull($request->getAttribute('normalizedParams'));
    }

    #[Test]
    public function appliesCustomHeaderAndServerParam(): void
    {
        $request = Requests::get('/api/count')
            ->withHeader('X-Api-Key', 'secret')
            ->withServerParam('HTTP_X_FORWARDED_FOR', '203.0.113.1')
            ->withoutNormalizedParams()
            ->build();

        self::assertSame('secret', $request->getHeaderLine('X-Api-Key'));
        self::assertSame('203.0.113.1', $request->getServerParams()['HTTP_X_FORWARDED_FOR']);
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function factoryMethodProvider(): iterable
    {
        yield 'patch' => ['patch', 'PATCH'];
        yield 'delete' => ['delete', 'DELETE'];
    }

    #[Test]
    #[DataProvider('factoryMethodProvider')]
    public function exposesFactoryForEveryHttpMethod(string $factory, string $expectedMethod): void
    {
        $request = Requests::{$factory}('/api/items/1')->withoutNormalizedParams()->build();

        self::assertSame($expectedMethod, $request->getMethod());
    }

    #[Test]
    #[RunInSeparateProcess]
    public function degradesGracefullyWhenEnvironmentIsNotInitialized(): void
    {
        $request = Requests::get('https://example.com/api/count')->build();

        self::assertNull($request->getAttribute('normalizedParams'));
    }

    #[Test]
    #[WithEnvironment]
    #[WithGlobal('TYPO3_CONF_VARS', ['SYS' => 'not-an-array'])]
    public function doesNotHideTypeErrorsFromMalformedSystemConfiguration(): void
    {
        $this->expectException(TypeError::class);

        Requests::get('https://example.com/api/count')->build();
    }

    #[Test]
    public function requestsFactoryIsNotInstantiable(): void
    {
        $constructor = (new ReflectionClass(Requests::class))->getConstructor();

        self::assertNotNull($constructor);
        self::assertTrue($constructor->isPrivate(), 'Requests must be a static-only factory.');
    }

    #[Test]
    public function withSiteSettingsExposesFlatSettingsViaGet(): void
    {
        $request = Requests::get('/api/count')
            ->withSiteSettings(['maintenance' => false])
            ->withoutNormalizedParams()
            ->build();

        self::assertFalse($this->siteFromRequest($request)->getSettings()->get('maintenance'));
    }

    #[Test]
    public function withSiteSettingsExposesNestedSettingsViaDotPath(): void
    {
        $request = Requests::get('/api/count')
            ->withSiteSettings(['maintenance' => ['enabled' => true]])
            ->withoutNormalizedParams()
            ->build();

        self::assertTrue($this->siteFromRequest($request)->getSettings()->get('maintenance.enabled'));
    }

    #[Test]
    public function withSiteSettingsFallsBackToDefaultForUnknownKey(): void
    {
        $request = Requests::get('/api/count')
            ->withSiteSettings(['maintenance' => false])
            ->withoutNormalizedParams()
            ->build();

        self::assertSame('fallback', $this->siteFromRequest($request)->getSettings()->get('unknown.key', 'fallback'));
    }

    #[Test]
    public function withSiteSettingsLeavesOtherSiteMethodsUnconfigured(): void
    {
        $request = Requests::get('/api/count')
            ->withSiteSettings(['maintenance' => false])
            ->withoutNormalizedParams()
            ->build();

        $site = $this->siteFromRequest($request);

        $this->expectException(Throwable::class);
        $site->getIdentifier();
    }

    #[Test]
    public function withSiteSettingsComposesWithOtherBuilderMethods(): void
    {
        $request = Requests::post('/api/items')
            ->withSiteSettings(['maintenance' => false])
            ->withJsonBody(['title' => 'Terrarium'])
            ->withoutNormalizedParams()
            ->build();

        self::assertFalse($this->siteFromRequest($request)->getSettings()->get('maintenance'));
        self::assertSame('application/json', $request->getHeaderLine('Content-Type'));
    }

    #[Test]
    public function withSiteBuildsAFullyFunctionalSite(): void
    {
        $request = Requests::get('/api/count')
            ->withSite('main', 1, ['base' => 'https://example.com/'])
            ->withoutNormalizedParams()
            ->build();

        $site = $this->siteFromRequest($request);

        self::assertSame('main', $site->getIdentifier());
        self::assertSame(1, $site->getRootPageId());
        self::assertSame('https://example.com/', (string) $site->getBase());
    }

    #[Test]
    public function withSiteDefaultsToAnEmptyConfiguration(): void
    {
        $request = Requests::get('/api/count')
            ->withSite('main', 1)
            ->withoutNormalizedParams()
            ->build();

        $site = $this->siteFromRequest($request);

        self::assertSame('main', $site->getIdentifier());
        self::assertNotEmpty($site->getLanguages());
    }

    #[Test]
    public function withSiteComposesWithOtherBuilderMethods(): void
    {
        $request = Requests::post('/api/items')
            ->withSite('main', 1, ['base' => 'https://example.com/'])
            ->withJsonBody(['title' => 'Terrarium'])
            ->withoutNormalizedParams()
            ->build();

        self::assertSame('main', $this->siteFromRequest($request)->getIdentifier());
        self::assertSame('application/json', $request->getHeaderLine('Content-Type'));
    }

    private function siteFromRequest(ServerRequestInterface $request): Site
    {
        $site = $request->getAttribute('site');
        self::assertInstanceOf(Site::class, $site);

        return $site;
    }
}
