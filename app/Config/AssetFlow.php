<?php

namespace App\Config;

use CodeIgniter\Config\BaseConfig;

/**
 * AssetFlow Configuration
 *
 * Configuration class for the AssetFlow UI asset management library.
 * Modify these settings to customize the default behavior.
 */
class AssetFlow extends BaseConfig
{
    /**
     * Default UI framework adapter
     *
     * Options: bootstrap5, tailwind, bulma, materialize, retrones, glassui, cyberpunk
     *
     * @var string
     */
    public $defaultAdapter = 'bootstrap5';

    /**
     * Environment mode
     *
     * 'development' - Uses unminified assets, local files when possible, no caching
     * 'production' - Uses minified assets, CDN preferred, aggressive caching
     *
     * @var string
     */
    public $environment = 'development';

    /**
     * Prefer CDN over local files
     *
     * When true, uses CDN URLs for framework assets.
     * When false, looks for assets in public/assets/vendor/{adapter}/
     *
     * @var bool
     */
    public $preferCdn = true;

    /**
     * Enable CDN fallback to local files
     *
     * When true and CDN fails to load, automatically loads local files.
     *
     * @var bool
     */
    public $cdnFallback = true;

    /**
     * Enable asset caching
     *
     * @var bool
     */
    public $cacheEnabled = true;

    /**
     * Cache time-to-live in seconds
     *
     * Default: 86400 (24 hours)
     *
     * @var int
     */
    public $cacheTtl = 86400;

    /**
     * Minify CSS assets
     *
     * @var bool
     */
    public $minifyCss = true;

    /**
     * Minify JavaScript assets
     *
     * @var bool
     */
    public $minifyJs = true;

    /**
     * Auto-initialize adapter on construction
     *
     * @var bool
     */
    public $autoInitialize = true;

    /**
     * Default theme configuration
     *
     * Theme variables specific to each adapter.
     * See individual adapter documentation for available options.
     *
     * @var array
     */
    public $theme = [
        // Example theme configurations:
        // 'primary' => '#6366f1',
        // 'secondary' => '#8b5cf6',
        // 'radius' => '0.5rem',
    ];

    /**
     * Framework version to use
     *
     * Leave as null to use the default version for each adapter.
     * Set to specific version string to override (e.g., '5.3.0' for Bootstrap).
     *
     * @var string|null
     */
    public $version = null;

    /**
     * Custom adapter mappings
     *
     * Add custom adapter class mappings here.
     * Format: 'adapter_name' => 'App\\Libraries\\AssetFlow\\Adapters\\CustomAdapter'
     *
     * @var array
     */
    public $customAdapters = [];

    /**
     * CDN fallback timeout in milliseconds
     *
     * How long to wait before falling back to local files.
     *
     * @var int
     */
    public $cdnTimeout = 3000;

    /**
     * Asset path base
     *
     * Base path for local assets in public folder.
     *
     * @var string
     */
    public $assetPathBase = '/assets/vendor';

    /**
     * Cache driver to use
     *
     * Options: file, redis, memcached, dummy
     *
     * @var string
     */
    public $cacheDriver = 'file';

    /**
     * Cache prefix for assetflow keys
     *
     * @var string
     */
    public $cachePrefix = 'assetflow_';

    /**
     * Enable debug mode
     *
     * When true, outputs debug information to console.
     *
     * @var bool
     */
    public $debug = false;

    /**
     * Preset theme configurations
     *
     * Predefined theme configurations for quick setup.
     *
     * @var array
     */
    public $presets = [
        'default' => [],
        'dark' => [
            'body-bg' => '#1a1a2e',
            'body-color' => '#e0e0e0',
        ],
        'light' => [
            'body-bg' => '#ffffff',
            'body-color' => '#333333',
        ],
        'corporate' => [
            'primary' => '#0056b3',
            'secondary' => '#6c757d',
        ],
        'startup' => [
            'primary' => '#6366f1',
            'secondary' => '#ec4899',
        ],
    ];

    /**
     * Get the active theme configuration
     *
     * @param string|null $presetName Preset name to load
     * @return array
     */
    public function getTheme(?string $presetName = null): array
    {
        if ($presetName && isset($this->presets[$presetName])) {
            return array_merge($this->theme, $this->presets[$presetName]);
        }
        return $this->theme;
    }

    /**
     * Set theme preset
     *
     * @param string $presetName Preset name from $presets
     * @return self
     */
    public function setPreset(string $presetName): self
    {
        if (isset($this->presets[$presetName])) {
            $this->theme = array_merge($this->theme, $this->presets[$presetName]);
        }
        return $this;
    }
}
