<?php

namespace App\Libraries\AssetFlow\Adapters;

use App\Libraries\AssetFlow\Interfaces\UiAdapterInterface;

/**
 * Tailwind CSS Adapter
 *
 * Provides asset registration and theming for Tailwind CSS.
 * Supports CDN for development and local builds for production.
 */
class Tailwind implements UiAdapterInterface
{
    /**
     * Adapter name
     */
    private const NAME = 'Tailwind CSS';

    /**
     * Current version
     */
    private string $version = '3.4.0';

    /**
     * CDN script URL for Tailwind Play CDN
     */
    private const CDN_SCRIPT = 'https://cdn.tailwindcss.com';

    /**
     * Local base path
     */
    private const LOCAL_BASE = '/assets/vendor/tailwind';

    /**
     * Global variable for CDN detection
     */
    private const GLOBAL_VAR = 'tailwind';

    /**
     * Theme configuration mapping
     */
    private const THEME_MAP = [
        'primary' => '--color-primary',
        'secondary' => '--color-secondary',
        'success' => '--color-success',
        'danger' => '--color-danger',
        'warning' => '--color-warning',
        'info' => '--color-info',
        'light' => '--color-light',
        'dark' => '--color-dark',
        'font-family' => '--font-family',
        'border-radius' => '--rounded',
    ];

    /**
     * Custom Tailwind config for CDN mode
     */
    private array $tailwindConfig = [];

    /**
     * Plugins to load in CDN mode
     */
    private array $plugins = [];

    /**
     * @inheritDoc
     */
    public function getName(): string
    {
        return self::NAME;
    }

    /**
     * @inheritDoc
     */
    public function getVersion(): string
    {
        return $this->version;
    }

    /**
     * @inheritDoc
     */
    public function setVersion(string $version): self
    {
        $this->version = $version;
        return $this;
    }

    /**
     * @inheritDoc
     */
    public function getAvailableVersions(): array
    {
        return ['3.4.0', '3.3.6', '3.3.3', '3.2.4', '3.1.8', '3.0.7', '2.2.19'];
    }

    /**
     * @inheritDoc
     */
    public function registerCss(bool $minified = true, bool $cdn = true): array
    {
        // Tailwind CDN uses JavaScript, not CSS files
        if ($cdn) {
            return [];
        }

        $suffix = $minified ? '.min.css' : '.css';
        return [self::LOCAL_BASE . '/' . $this->version . '/tailwind' . $suffix];
    }

    /**
     * @inheritDoc
     */
    public function registerJs(bool $minified = true, bool $cdn = true): array
    {
        if ($cdn) {
            return [self::CDN_SCRIPT];
        }

        $suffix = $minified ? '.min.js' : '.js';
        return [self::LOCAL_BASE . '/' . $this->version . '/tailwind' . $suffix];
    }

    /**
     * @inheritDoc
     */
    public function getThemeVariables(array $themeConfig): string
    {
        $config = [];

        // Handle colors
        if (isset($themeConfig['colors']) && is_array($themeConfig['colors'])) {
            foreach ($themeConfig['colors'] as $name => $color) {
                $config[] = "  '{$name}': '{$color}',";
            }
        }

        // Handle individual theme variables
        foreach ($themeConfig as $key => $value) {
            if (in_array($key, ['primary', 'secondary', 'success', 'danger', 'warning', 'info', 'light', 'dark'])) {
                $config[] = "  '{$key}': '{$value}',";
            }
        }

        if (empty($config)) {
            return '';
        }

        return "tailwind.config = {\n  theme: {\n    extend: {\n" . implode("\n", $config) . "\n    }\n  }\n}";
    }

    /**
     * Set custom Tailwind configuration for CDN mode
     *
     * @param array $config Tailwind configuration array
     * @return self
     */
    public function setTailwindConfig(array $config): self
    {
        $this->tailwindConfig = $config;
        return $this;
    }

    /**
     * Add Tailwind plugins for CDN mode
     *
     * @param array $plugins Plugin names or URLs
     * @return self
     */
    public function addPlugins(array $plugins): self
    {
        $this->plugins = array_merge($this->plugins, $plugins);
        return $this;
    }

    /**
     * @inheritDoc
     */
    public function getMetaTags(): array
    {
        return [
            'viewport' => 'width=device-width, initial-scale=1',
        ];
    }

    /**
     * @inheritDoc
     */
    public function getPreconnectUrls(): array
    {
        return [
            'https://cdn.tailwindcss.com',
        ];
    }

    /**
     * @inheritDoc
     */
    public function getBodyAttributes(): array
    {
        return [];
    }

    /**
     * @inheritDoc
     */
    public function getCdnFallback(string $localPath, string $globalVar): string
    {
        return <<<JS
<script>
(function() {
    var checkGlobal = '{$globalVar}';
    if (typeof window[checkGlobal] === 'undefined') {
        var script = document.createElement('script');
        script.src = '{$localPath}';
        script.onload = function() {
            console.log('Tailwind CSS loaded from local fallback');
        };
        document.head.appendChild(script);
    }
})();
</script>
JS;
    }

    /**
     * @inheritDoc
     */
    public function getInitScript(): string
    {
        // Build CDN config script
        $configScript = '';

        if (!empty($this->tailwindConfig) || !empty($this->plugins)) {
            $configArray = [];

            if (!empty($this->plugins)) {
                $pluginsArray = array_map(function($plugin) {
                    return "'{$plugin}'";
                }, $this->plugins);
                $configArray[] = "plugins: [" . implode(', ', $pluginsArray) . "]";
            }

            if (!empty($this->tailwindConfig)) {
                foreach ($this->tailwindConfig as $key => $value) {
                    if (is_array($value)) {
                        $configArray[] = "{$key}: " . json_encode($value);
                    } else {
                        $configArray[] = "{$key}: '{$value}'";
                    }
                }
            }

            $configScript = "tailwind.config = {\n  " . implode(",\n  ", $configArray) . "\n}\n";
        }

        return $configScript;
    }

    /**
     * Get the CDN script URL with configuration
     *
     * @param array $themeConfig Theme configuration
     * @return string Full CDN script tag
     */
    public function getCdnScript(array $themeConfig = []): string
    {
        $configParams = [];

        // Add theme colors as config
        if (isset($themeConfig['colors']) && is_array($themeConfig['colors'])) {
            foreach ($themeConfig['colors'] as $name => $color) {
                $configParams[] = "{$name}:'{$color}'";
            }
        }

        // Add plugins
        if (!empty($this->plugins)) {
            $configParams[] = 'plugins:[' . implode(',', array_map(function($p) {
                return "'{$p}'";
            }, $this->plugins)) . ']';
        }

        $configString = !empty($configParams) ? '?config=' . implode(',', $configParams) : '';

        return '<script src="' . self::CDN_SCRIPT . $configString . '"></script>';
    }
}
