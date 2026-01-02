<?php

namespace App\Libraries\AssetFlow;

use App\Libraries\AssetFlow\Adapters\Bootstrap5;
use App\Libraries\AssetFlow\Adapters\Tailwind;
use App\Libraries\AssetFlow\Adapters\Bulma;
use App\Libraries\AssetFlow\Adapters\Materialize;
use App\Libraries\AssetFlow\Adapters\RetroNES;
use App\Libraries\AssetFlow\Adapters\GlassUi;
use App\Libraries\AssetFlow\Adapters\CyberPunk;
use App\Libraries\AssetFlow\Interfaces\UiAdapterInterface;
use App\Libraries\AssetFlow\Drivers\Minifier;
use App\Libraries\AssetFlow\Drivers\Cacher;

/**
 * AssetManager - Main class for UI asset management
 *
 * A comprehensive CodeIgniter 4 library for managing UI framework assets
 * with support for multiple adapters, caching, minification, and theming.
 */
class AssetManager
{
    /**
     * Default configuration
     */
    private array $config = [
        'default_adapter' => 'bootstrap5',
        'environment' => 'development',
        'prefer_cdn' => true,
        'cdn_fallback' => true,
        'cache_enabled' => true,
        'cache_ttl' => 86400,
        'minify_css' => true,
        'minify_js' => true,
        'auto_initialize' => true,
        'theme' => [],
        'version' => null,
    ];

    /**
     * Current adapter instance
     */
    private ?UiAdapterInterface $adapter = null;

    /**
     * Adapter registry
     */
    private array $adapters = [];

    /**
     * Minifier driver
     */
    private ?Minifier $minifier = null;

    /**
     * Cache driver
     */
    private ?Cacher $cacher = null;

    /**
     * Head assets rendered HTML
     */
    private ?string $headAssets = null;

    /**
     * Script assets rendered HTML
     */
    private ?string $scriptAssets = null;

    /**
     * Registered additional CSS assets
     */
    private array $additionalCss = [];

    /**
     * Registered additional JS assets
     */
    private array $additionalJs = [];

    /**
     * Constructor
     *
     * @param array $configuration Custom configuration
     */
    public function __construct(array $configuration = [])
    {
        $this->config = array_merge($this->config, $configuration);
        $this->initializeDrivers();
        $this->registerBuiltInAdapters();

        if ($this->config['auto_initialize']) {
            $this->initializeAdapter();
        }
    }

    /**
     * Initialize drivers (minifier and cacher)
     *
     * @return void
     */
    private function initializeDrivers(): void
    {
        $this->minifier = new Minifier([
            'css' => $this->config['minify_css'],
            'js' => $this->config['minify_js'],
            'level' => $this->config['environment'] === 'production' ? 'advanced' : 'basic',
        ]);

        $this->cacher = new Cacher([
            'enabled' => $this->config['cache_enabled'],
            'ttl' => $this->config['cache_ttl'],
        ]);
    }

    /**
     * Register built-in adapters
     *
     * @return void
     */
    private function registerBuiltInAdapters(): void
    {
        $this->adapters = [
            'bootstrap5' => new Bootstrap5(),
            'tailwind' => new Tailwind(),
            'bulma' => new Bulma(),
            'materialize' => new Materialize(),
            'retrones' => new RetroNES(),
            'glassui' => new GlassUi(),
            'cyberpunk' => new CyberPunk(),
        ];
    }

    /**
     * Initialize the current adapter based on configuration
     *
     * @return self
     */
    public function initializeAdapter(): self
    {
        $adapterName = $this->config['default_adapter'];
        return $this->setAdapter($adapterName);
    }

    /**
     * Set the current adapter
     *
     * @param string $name Adapter name
     * @return self
     */
    public function setAdapter(string $name): self
    {
        $name = strtolower($name);

        if (isset($this->adapters[$name])) {
            $this->adapter = $this->adapters[$name];

            // Set version if configured
            if ($this->config['version'] !== null) {
                $this->adapter->setVersion($this->config['version']);
            }
        }

        // Clear cached assets
        $this->headAssets = null;
        $this->scriptAssets = null;

        return $this;
    }

    /**
     * Get current adapter
     *
     * @return UiAdapterInterface|null
     */
    public function getAdapter(): ?UiAdapterInterface
    {
        return $this->adapter;
    }

    /**
     * Register a custom adapter
     *
     * @param string $name Adapter name
     * @param UiAdapterInterface $adapter Adapter instance
     * @return self
     */
    public function registerAdapter(string $name, UiAdapterInterface $adapter): self
    {
        $this->adapters[strtolower($name)] = $adapter;
        return $this;
    }

    /**
     * Get all registered adapters
     *
     * @return array
     */
    public function getRegisteredAdapters(): array
    {
        return array_keys($this->adapters);
    }

    /**
     * Set adapter version
     *
     * @param string $version Version string
     * @return self
     */
    public function setVersion(string $version): self
    {
        if ($this->adapter) {
            $this->adapter->setVersion($version);
            $this->headAssets = null;
            $this->scriptAssets = null;
        }
        return $this;
    }

    /**
     * Set theme configuration
     *
     * @param array $theme Theme configuration array
     * @return self
     */
    public function setTheme(array $theme): self
    {
        $this->config['theme'] = $theme;
        $this->headAssets = null;
        return $this;
    }

    /**
     * Add additional CSS asset
     *
     * @param string $path CSS file path or URL
     * @param array $attributes Link attributes
     * @return self
     */
    public function addCss(string $path, array $attributes = []): self
    {
        $this->additionalCss[] = [
            'path' => $path,
            'attributes' => $attributes,
        ];
        $this->headAssets = null;
        return $this;
    }

    /**
     * Add additional JS asset
     *
     * @param string $path JS file path or URL
     * @param array $attributes Script attributes
     * @return self
     */
    public function addJs(string $path, array $attributes = []): self
    {
        $this->additionalJs[] = [
            'path' => $path,
            'attributes' => $attributes,
        ];
        $this->scriptAssets = null;
        return $this;
    }

    /**
     * Render head assets (CSS, meta tags, preconnect)
     *
     * @return string HTML output
     */
    public function renderHead(): string
    {
        if ($this->headAssets !== null) {
            return $this->headAssets;
        }

        // Try cache first
        $cacheKey = $this->cacher->buildHtmlKey(
            $this->config['default_adapter'],
            $this->adapter?->getVersion() ?? 'default',
            $this->config['theme'],
            'head'
        );

        if ($this->config['cache_enabled'] && ($cached = $this->cacher->get($cacheKey))) {
            $this->headAssets = $cached;
            return $cached;
        }

        $output = [];

        // Add meta tags
        if ($this->adapter) {
            foreach ($this->adapter->getMetaTags() as $name => $content) {
                $output[] = '<meta name="' . $name . '" content="' . $content . '">';
            }

            // Add preconnect URLs
            foreach ($this->adapter->getPreconnectUrls() as $url) {
                $output[] = '<link rel="preconnect" href="' . $url . '">';
            }
        }

        // Add framework CSS
        if ($this->adapter) {
            $cdn = $this->config['prefer_cdn'];
            $minified = $this->config['environment'] === 'production';

            foreach ($this->adapter->registerCss($minified, $cdn) as $cssUrl) {
                $output[] = $this->generateCssLink($cssUrl);
            }
        }

        // Add additional CSS
        foreach ($this->additionalCss as $css) {
            $output[] = $this->generateCssLink($css['path'], $css['attributes']);
        }

        // Add theme variables
        if ($this->adapter && !empty($this->config['theme'])) {
            $themeVariables = $this->adapter->getThemeVariables($this->config['theme']);
            if ($themeVariables) {
                $output[] = '<style>' . "\n" . $themeVariables . "\n" . '</style>';
            }
        }

        $this->headAssets = implode("\n", $output) . "\n";

        // Cache the result
        if ($this->config['cache_enabled']) {
            $this->cacher->set($cacheKey, $this->headAssets);
        }

        return $this->headAssets;
    }

    /**
     * Render script assets (JS)
     *
     * @return string HTML output
     */
    public function renderScripts(): string
    {
        if ($this->scriptAssets !== null) {
            return $this->scriptAssets;
        }

        // Try cache first
        $cacheKey = $this->cacher->buildHtmlKey(
            $this->config['default_adapter'],
            $this->adapter?->getVersion() ?? 'default',
            $this->config['theme'],
            'scripts'
        );

        if ($this->config['cache_enabled'] && ($cached = $this->cacher->get($cacheKey))) {
            $this->scriptAssets = $cached;
            return $cached;
        }

        $output = [];

        // Add framework JS
        if ($this->adapter) {
            $cdn = $this->config['prefer_cdn'];
            $minified = $this->config['environment'] === 'production';

            foreach ($this->adapter->registerJs($minified, $cdn) as $jsUrl) {
                $output[] = $this->generateJsScript($jsUrl);
            }
        }

        // Add additional JS
        foreach ($this->additionalJs as $js) {
            $output[] = $this->generateJsScript($js['path'], $js['attributes']);
        }

        // Add CDN fallback if enabled
        if ($this->config['cdn_fallback'] && $this->adapter) {
            $fallback = $this->adapter->getCdnFallback(
                $this->config['prefer_cdn'] ? '' : '/assets',
                $this->adapter::GLOBAL_VAR
            );
            if ($fallback) {
                $output[] = $fallback;
            }
        }

        // Add initialization script
        if ($this->adapter) {
            $initScript = $this->adapter->getInitScript();
            if ($initScript) {
                $output[] = '<script>' . "\n" . $initScript . "\n" . '</script>';
            }
        }

        $this->scriptAssets = implode("\n", $output) . "\n";

        // Cache the result
        if ($this->config['cache_enabled']) {
            $this->cacher->set($cacheKey, $this->scriptAssets);
        }

        return $this->scriptAssets;
    }

    /**
     * Render body attributes
     *
     * @return string HTML attributes string
     */
    public function renderBodyAttributes(): string
    {
        if (!$this->adapter) {
            return '';
        }

        $attributes = $this->adapter->getBodyAttributes();
        $attrs = [];

        foreach ($attributes as $name => $value) {
            $attrs[] = $name . '="' . htmlspecialchars($value, ENT_QUOTES, 'UTF-8') . '"';
        }

        return implode(' ', $attrs);
    }

    /**
     * Generate CSS link tag
     *
     * @param string $path URL or path
     * @param array $attributes Additional attributes
     * @return string HTML
     */
    private function generateCssLink(string $path, array $attributes = []): string
    {
        $attrString = '';

        $defaultAttrs = [
            'rel' => 'stylesheet',
            'type' => 'text/css',
        ];

        $attrs = array_merge($defaultAttrs, $attributes);
        $attrs['href'] = $path;

        foreach ($attrs as $name => $value) {
            if ($value !== null) {
                $attrString .= ' ' . $name . '="' . htmlspecialchars($value, ENT_QUOTES, 'UTF-8') . '"';
            }
        }

        return '<link' . $attrString . '>';
    }

    /**
     * Generate JS script tag
     *
     * @param string $path URL or path
     * @param array $attributes Additional attributes
     * @return string HTML
     */
    private function generateJsScript(string $path, array $attributes = []): string
    {
        $attrString = '';

        $defaultAttrs = [
            'type' => 'text/javascript',
        ];

        $attrs = array_merge($defaultAttrs, $attributes);
        $attrs['src'] = $path;

        foreach ($attrs as $name => $value) {
            if ($value !== null) {
                $attrString .= ' ' . $name . '="' . htmlspecialchars($value, ENT_QUOTES, 'UTF-8') . '"';
            }
        }

        return '<script' . $attrString . '></script>';
    }

    /**
     * Clear all caches
     *
     * @return self
     */
    public function clearCache(): self
    {
        $this->cacher->invalidateAll();
        $this->headAssets = null;
        $this->scriptAssets = null;
        return $this;
    }

    /**
     * Get configuration
     *
     * @return array
     */
    public function getConfig(): array
    {
        return $this->config;
    }

    /**
     * Update configuration
     *
     * @param array $config New configuration
     * @return self
     */
    public function setConfig(array $config): self
    {
        $this->config = array_merge($this->config, $config);
        return $this;
    }

    /**
     * Get cache statistics
     *
     * @return array
     */
    public function getCacheStats(): array
    {
        return $this->cacher->getStats();
    }

    /**
     * Get available versions for current adapter
     *
     * @return array
     */
    public function getAvailableVersions(): array
    {
        if ($this->adapter) {
            return $this->adapter->getAvailableVersions();
        }
        return [];
    }

    /**
     * Check if adapter is loaded
     *
     * @return bool
     */
    public function hasAdapter(): bool
    {
        return $this->adapter !== null;
    }

    /**
     * Get adapter name
     *
     * @return string|null
     */
    public function getAdapterName(): ?string
    {
        return $this->adapter?->getName();
    }

    /**
     * Switch to development mode
     *
     * @return self
     */
    public function enableDevelopment(): self
    {
        $this->config['environment'] = 'development';
        $this->minifier->setConfig(['css' => false, 'js' => false]);
        $this->clearCache();
        return $this;
    }

    /**
     * Switch to production mode
     *
     * @return self
     */
    public function enableProduction(): self
    {
        $this->config['environment'] = 'production';
        $this->minifier->setConfig(['css' => true, 'js' => true]);
        $this->clearCache();
        return $this;
    }

    /**
     * Disable CDN and use local assets
     *
     * @return self
     */
    public function disableCdn(): self
    {
        $this->config['prefer_cdn'] = false;
        $this->clearCache();
        return $this;
    }

    /**
     * Enable CDN usage
     *
     * @return self
     */
    public function enableCdn(): self
    {
        $this->config['prefer_cdn'] = true;
        $this->clearCache();
        return $this;
    }

    /**
     * Get minifier instance
     *
     * @return Minifier
     */
    public function getMinifier(): Minifier
    {
        return $this->minifier;
    }

    /**
     * Get cacher instance
     *
     * @return Cacher
     */
    public function getCacher(): Cacher
    {
        return $this->cacher;
    }
}
