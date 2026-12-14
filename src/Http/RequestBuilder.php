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

namespace KonradMichalik\Ttt\Http;

use Error;
use ReflectionClass;
use TYPO3\CMS\Core\Core\Environment;
use TYPO3\CMS\Core\Http\{NormalizedParams, ServerRequest, Stream};
use TYPO3\CMS\Core\Site\Entity\{Site, SiteSettings};

use function json_encode;
use function method_exists;

/**
 * RequestBuilder.
 *
 * Mutable fluent builder producing a TYPO3 ServerRequest including a derived
 * "normalizedParams" attribute. All with*() methods change the builder and
 * return $this for chaining; build() may be called multiple times. A builder
 * shared between tests carries its state along: create a fresh one per test.
 *
 * @author Konrad Michalik <hej@konradmichalik.dev>
 * @license GPL-3.0-or-later
 */
final class RequestBuilder
{
    /** @var array<string, string> */
    private array $headers = [];

    /** @var array<string, mixed> */
    private array $serverParams = [];

    /** @var array<string, mixed> */
    private array $queryParams = [];

    /** @var array<string, mixed> */
    private array $attributes = [];

    /** @var array<string, mixed>|null */
    private ?array $parsedBody = null;

    private ?string $rawBody = null;

    private bool $withNormalizedParams = true;

    public function __construct(
        private readonly string $method,
        private readonly string $uri,
    ) {}

    public function withHeader(string $name, string $value): self
    {
        $this->headers[$name] = $value;

        return $this;
    }

    /**
     * @param array<string, mixed> $body
     */
    public function withJsonBody(array $body): self
    {
        $this->rawBody = json_encode($body, \JSON_THROW_ON_ERROR);
        $this->headers['Content-Type'] = 'application/json';

        return $this;
    }

    /**
     * @param array<string, mixed> $parsedBody
     */
    public function withParsedBody(array $parsedBody): self
    {
        $this->parsedBody = $parsedBody;

        return $this;
    }

    /**
     * @param array<string, mixed> $queryParams
     */
    public function withQueryParams(array $queryParams): self
    {
        $this->queryParams = $queryParams;

        return $this;
    }

    public function withRemoteAddress(string $remoteAddress): self
    {
        $this->serverParams['REMOTE_ADDR'] = $remoteAddress;

        return $this;
    }

    public function withServerParam(string $name, mixed $value): self
    {
        $this->serverParams[$name] = $value;

        return $this;
    }

    public function withAttribute(string $name, mixed $value): self
    {
        $this->attributes[$name] = $value;

        return $this;
    }

    /**
     * Sets the "site" attribute to a Site stub whose getSettings() returns a
     * real SiteSettings instance built from $settings. Other Site methods are
     * intentionally left unconfigured (calling them fails), since
     * SiteSettings is final and readonly and therefore cannot be mocked.
     *
     * @param array<string, mixed> $settings
     */
    public function withSiteSettings(array $settings): self
    {
        $siteSettings = self::createSiteSettings($settings);

        $site = new class($siteSettings) extends Site {
            public function __construct(private readonly SiteSettings $siteSettings) {}

            public function getSettings(): SiteSettings
            {
                return $this->siteSettings;
            }
        };

        return $this->withAttribute('site', $site);
    }

    /**
     * Sets the "site" attribute to a real, fully functional Site instance
     * built from the given identifier, root page ID and configuration (base,
     * languages, ...). Unlike withSiteSettings(), every Site method works as
     * expected, not just getSettings().
     *
     * @param array<string, mixed> $configuration
     */
    public function withSite(string $identifier, int $rootPageId, array $configuration = []): self
    {
        return $this->withAttribute('site', new Site($identifier, $rootPageId, $configuration));
    }

    public function withoutNormalizedParams(): self
    {
        $this->withNormalizedParams = false;

        return $this;
    }

    public function build(): ServerRequest
    {
        $request = new ServerRequest($this->uri, $this->method, 'php://input', $this->headers, $this->serverParams);

        if (null !== $this->rawBody) {
            $stream = new Stream('php://temp', 'rw');
            $stream->write($this->rawBody);
            $stream->rewind();
            $request = $request->withBody($stream);
        }

        if (null !== $this->parsedBody) {
            $request = $request->withParsedBody($this->parsedBody);
        }

        if ([] !== $this->queryParams) {
            $request = $request->withQueryParams($this->queryParams);
        }

        foreach ($this->attributes as $name => $value) {
            $request = $request->withAttribute($name, $value);
        }

        if ($this->withNormalizedParams && !isset($this->attributes['normalizedParams']) && self::isEnvironmentInitialized()) {
            $request = $request->withAttribute(
                'normalizedParams',
                NormalizedParams::createFromRequest($request, $GLOBALS['TYPO3_CONF_VARS']['SYS'] ?? []),
            );
        }

        return $request;
    }

    /**
     * Environment has no "is initialized" check: before initialize() its
     * getters fail on the unset values. Only this single call is guarded, so
     * real errors while deriving normalizedParams still surface.
     */
    private static function isEnvironmentInitialized(): bool
    {
        try {
            Environment::getContext();
        } catch (Error) {
            return false;
        }

        return true;
    }

    /**
     * TYPO3 13.4+ builds SiteSettings through createFromSettingsTree(), while
     * 12.4 has no such factory and takes the settings tree in the constructor.
     *
     * @param array<string, mixed> $settings
     */
    private static function createSiteSettings(array $settings): SiteSettings
    {
        // @phpstan-ignore function.alreadyNarrowedType (always true on the installed 13.4+ core)
        if (method_exists(SiteSettings::class, 'createFromSettingsTree')) {
            return SiteSettings::createFromSettingsTree($settings);
        }

        return (new ReflectionClass(SiteSettings::class))->newInstance($settings);
    }
}
