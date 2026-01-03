<?php

namespace App\Libraries\AssetFlow;

use App\Libraries\AssetFlow\Adapters\Bootstrap5;
use App\Libraries\AssetFlow\Adapters\Tailwind;
use App\Libraries\AssetFlow\Adapters\Bulma;
use App\Libraries\AssetFlow\Adapters\Materialize;
use App\Libraries\AssetFlow\Adapters\RetroNES;
use App\Libraries\AssetFlow\Adapters\GlassUi;
use App\Libraries\AssetFlow\Adapters\CyberPunk;
use App\Libraries\AssetFlow\Adapters\ComponentBridge;
use App\Libraries\AssetFlow\Interfaces\UiAdapterInterface;
use App\Libraries\AssetFlow\Drivers\Minifier;
use App\Libraries\AssetFlow\Drivers\Cacher;
use App\Libraries\AssetFlow\Drivers\AssetBundler;
use App\Libraries\AssetFlow\Drivers\ImageOptimizer;
use App\Libraries\AssetFlow\Drivers\CriticalCssLoader;
use App\Libraries\AssetFlow\Drivers\SecurityHeaders;

/**
 * AssetManager - Main class for UI asset management with advanced features
 *
 * A comprehensive CodeIgniter 4 library for managing UI framework assets
 * with support for multiple adapters, caching, minification, theming,
 * asset bundling, image optimization, critical CSS, and security headers.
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
        // Advanced features
        'bundling_enabled' => false,
        'bundles' => [],
        'image_optimization' => true,
        'critical_css' => false,
        'security_headers' => false,
        'component_bridge' => false,
        'framework' => 'vue',
        'framework_version' => '3',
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
     * Driver instances
     */
    private ?Minifier $minifier = null;
    private ?Cacher $cacher = null;
    private ?AssetBundler $bundler = null;
    private ?ImageOptimizer $imageOptimizer = null;
    private ?CriticalCssLoader $criticalCss = null;
    private ?SecurityHeaders $securityHeaders = null;

    /**
     * Rendered output cache
     */
    private ?string $headAssets = null;
    private ?string $scriptAssets = null;

    /**
     * Additional assets
     */
    private array $additionalCss = [];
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
     * Initialize all driver instances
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

        // Initialize advanced drivers
        if ($this->config['bundling_enabled']) {
            $this->bundler = new AssetBundler($this->config['bundles'], [
                'minify_css' => $this->config['minify_css'],
                'minify_js' => $this->config['minify_js'],
                'environment' => $this->config['environment'],
                'output_dir' => 'public/assets/dist',
                'manifest_path' => 'public/assets/dist/manifest.json',
            ]);
        }

        if ($this->config['image_optimization']) {
            $this->imageOptimizer = new ImageOptimizer([
                'enabled' => $this->config['environment'] === 'production',
                'lazy_loading' => true,
                'serve_webp' => $this->config['environment'] === 'production',
            ]);
        }

        if ($this->config['critical_css']) {
            $this->criticalCss = new CriticalCssLoader([
                'enabled' => $this->config['environment'] === 'production',
                'inline_enabled' => true,
            ]);
        }

        if ($this->config['security_headers']) {
            $this->securityHeaders = new SecurityHeaders([
                'enabled' => true,
                'csp_enabled' => $this->config['environment'] === 'production',
                'generate_nonce' => $this->config['environment'] === 'production',
            ]);
        }
    }

    /**
     * Register built-in adapters including advanced ones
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
            'components' => (new ComponentBridge())->setFramework($this->config['framework'])
                                                   ->setVersion($this->config['framework_version']),
        ];
    }

    /**
     * Initialize the current adapter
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

        // Add critical CSS if enabled
        if ($this->criticalCss && $this->config['critical_css']) {
            // Critical CSS is rendered separately via renderCriticalCss()
        }

        // Add framework CSS
        if ($this->adapter) {
            $cdn = $this->config['prefer_cdn'];
            $minified = $this->config['environment'] === 'production';

            foreach ($this->adapter->registerCss($minified, $cdn) as $cssUrl) {
                $output[] = $this->generateCssLink($cssUrl);
            }
        }

        // Add bundled CSS if enabled
        if ($this->bundler && $this->config['bundling_enabled']) {
            foreach ($this->config['bundles'] as $bundleName => $bundleConfig) {
                if (($bundleConfig['type'] ?? 'css') === 'css') {
                    $bundleUrl = $this->bundler->getBundleUrl($bundleName);
                    if ($bundleUrl) {
                        $output[] = $this->generateCssLink($bundleUrl);
                    }
                }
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

        $output = [];

        // Add framework JS
        if ($this->adapter) {
            $cdn = $this->config['prefer_cdn'];
            $minified = $this->config['environment'] === 'production';

            foreach ($this->adapter->registerJs($minified, $cdn) as $jsUrl) {
                $output[] = $this->generateJsScript($jsUrl);
            }
        }

        // Add bundled JS if enabled
        if ($this->bundler && $this->config['bundling_enabled']) {
            foreach ($this->config['bundles'] as $bundleName => $bundleConfig) {
                if (($bundleConfig['type'] ?? 'js') === 'js') {
                    $bundleUrl = $this->bundler->getBundleUrl($bundleName);
                    if ($bundleUrl) {
                        $output[] = $this->generateJsScript($bundleUrl);
                    }
                }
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
                $this->adapter::GLOBAL_VAR ?? 'undefined'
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
        return $this->scriptAssets;
    }

    /**
     * Render critical CSS for FCP optimization
     *
     * @param string $cssPath Path to CSS file
     * @param string $pageKey Page identifier
     * @return string Critical CSS HTML
     */
    public function renderCriticalCss(string $cssPath, string $pageKey = 'default'): string
    {
        if (!$this->criticalCss) {
            return '';
        }

        return $this->criticalCss->renderCritical($cssPath, $pageKey);
    }

    /**
     * Render preload links for critical assets
     *
     * @param array $assets Array of asset paths
     * @return string Preload link HTML
     */
    public function renderPreloadLinks(array $assets): string
    {
        if (!$this->criticalCss) {
            return '';
        }

        return $this->criticalCss->renderPreloadLinks($assets);
    }

    /**
     * Apply security headers to response
     *
     * @return self
     */
    public function applySecurityHeaders(): self
    {
        if ($this->securityHeaders) {
            $this->securityHeaders->generate();
            $this->securityHeaders->applyToResponse();
        }

        return $this;
    }

    /**
     * Get security nonce
     *
     * @return string|null
     */
    public function getSecurityNonce(): ?string
    {
        if (!$this->securityHeaders) {
            return null;
        }

        return $this->securityHeaders->getNonce();
    }

    /**
     * Add nonce to HTML content for inline scripts/styles
     *
     * @param string $html HTML content
     * @return string HTML with nonce attributes
     */
    public function addNonceToTags(string $html): string
    {
        if (!$this->securityHeaders) {
            return $html;
        }

        return $this->securityHeaders->addNonceToTags($html);
    }

    /**
     * Render optimized image
     *
     * @param string $src Image source
     * @param array $attributes HTML attributes
     * @param array $options Optimization options
     * @return string HTML img tag
     */
    public function renderImage(string $src, array $attributes = [], array $options = []): string
    {
        if (!$this->imageOptimizer) {
            return '<img src="' . htmlspecialchars($src, ENT_QUOTES, 'UTF-8') . '">';
        }

        return $this->imageOptimizer->renderImage($src, $attributes, $options);
    }

    /**
     * Render image with WebP support
     *
     * @param string $src Image source
     * @param array $attributes HTML attributes
     * @param array $options Optimization options
     * @return string HTML picture element
     */
    public function renderImageWithWebP(string $src, array $attributes = [], array $options = []): string
    {
        if (!$this->imageOptimizer) {
            return '<img src="' . htmlspecialchars($src, ENT_QUOTES, 'UTF-8') . '">';
        }

        return $this->imageOptimizer->renderWithWebP($src, $attributes, $options);
    }

    /**
     * Build all asset bundles
     *
     * @param bool $forceRebuild Force rebuild
     * @return array Build results
     */
    public function buildBundles(bool $forceRebuild = false): array
    {
        if (!$this->bundler) {
            return [
                'success' => false,
                'error' => 'Bundling is not enabled',
            ];
        }

        return $this->bundler->buildAll($forceRebuild);
    }

    /**
     * Analyze bundle sizes
     *
     * @return array Analysis results
     */
    public function analyzeBundles(): array
    {
        if (!$this->bundler) {
            return [
                'success' => false,
                'error' => 'Bundling is not enabled',
            ];
        }

        return $this->bundler->analyze();
    }

    /**
     * Render component using ComponentBridge
     *
     * @param string $name Component name
     * @param array $props Component props
     * @param array $options Render options
     * @return string HTML
     */
    public function renderComponent(string $name, array $props = [], array $options = []): string
    {
        $componentBridge = $this->adapters['components'] ?? null;

        if (!$componentBridge) {
            return '';
        }

        return $componentBridge->renderComponent($name, $props, $options);
    }

    /**
     * Register a component for the component bridge
     *
     * @param string $id Component ID
     * @param string $template HTML template
     * @param array $props Component props
     * @return self
     */
    public function registerComponent(string $id, string $template, array $props = []): self
    {
        $componentBridge = $this->adapters['components'] ?? null;

        if ($componentBridge) {
            $componentBridge->registerComponent($id, $template, $props);
        }

        return $this;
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
     * Clear image optimization cache
     *
     * @return array List of deleted files
     */
    public function clearImageCache(): array
    {
        if (!$this->imageOptimizer) {
            return [];
        }

        return $this->imageOptimizer->clearCache();
    }

    /**
     * Clear critical CSS cache
     *
     * @return int Number of files deleted
     */
    public function clearCriticalCssCache(): int
    {
        if (!$this->criticalCss) {
            return 0;
        }

        return $this->criticalCss->clearCache();
    }

    /**
     * Get all cache statistics
     *
     * @return array Statistics
     */
    public function getCacheStats(): array
    {
        $stats = $this->cacher->getStats();

        if ($this->imageOptimizer) {
            $stats['image_cache'] = $this->imageOptimizer->getCacheStats();
        }

        if ($this->criticalCss) {
            $stats['critical_css_cache'] = $this->criticalCss->getCacheStats();
        }

        return $stats;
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
     * Enable asset bundling
     *
     * @param array $bundles Bundle configuration
     * @return self
     */
    public function enableBundling(array $bundles = []): self
    {
        $this->config['bundling_enabled'] = true;
        if (!empty($bundles)) {
            $this->config['bundles'] = $bundles;
        }

        $this->bundler = new AssetBundler($this->config['bundles'], [
            'minify_css' => $this->config['minify_css'],
            'minify_js' => $this->config['minify_js'],
            'environment' => $this->config['environment'],
        ]);

        return $this;
    }

    /**
     * Enable critical CSS
     *
     * @return self
     */
    public function enableCriticalCss(): self
    {
        $this->config['critical_css'] = true;
        $this->criticalCss = new CriticalCssLoader([
            'enabled' => true,
            'inline_enabled' => true,
        ]);
        return $this;
    }

    /**
     * Enable security headers
     *
     * @param array $policy CSP policy
     * @return self
     */
    public function enableSecurityHeaders(array $policy = []): self
    {
        $this->config['security_headers'] = true;
        $this->securityHeaders = new SecurityHeaders([
            'enabled' => true,
            'csp_enabled' => true,
            'csp_policy' => $policy,
            'generate_nonce' => $this->config['environment'] === 'production',
        ]);
        return $this;
    }

    /**
     * Get driver instances
     *
     * @return array
     */
    public function getDrivers(): array
    {
        return [
            'minifier' => $this->minifier,
            'cacher' => $this->cacher,
            'bundler' => $this->bundler,
            'imageOptimizer' => $this->imageOptimizer,
            'criticalCss' => $this->criticalCss,
            'securityHeaders' => $this->securityHeaders,
        ];
    }
}
