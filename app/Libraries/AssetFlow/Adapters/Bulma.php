<?php

namespace App\Libraries\AssetFlow\Adapters;

use App\Libraries\AssetFlow\Interfaces\UiAdapterInterface;

/**
 * Bulma CSS Adapter
 *
 * Provides asset registration and theming for Bulma CSS framework.
 * A modern, lightweight CSS framework based on Flexbox.
 */
class Bulma implements UiAdapterInterface
{
    /**
     * Adapter name
     */
    private const NAME = 'Bulma';

    /**
     * Current version
     */
    private string $version = '1.0.0';

    /**
     * CDN base URL
     */
    private const CDN_BASE = 'https://cdn.jsdelivr.net/npm/bulma@';

    /**
     * Local base path
     */
    private const LOCAL_BASE = '/assets/vendor/bulma';

    /**
     * Global variable for CDN detection
     */
    private const GLOBAL_VAR = 'bulma';

    /**
     * Theme variable mappings (Bulma uses CSS variables)
     */
    private const THEME_MAP = [
        'primary' => '--bulma-primary',
        'link' => '--bulma-link',
        'info' => '--bulma-info',
        'success' => '--bulma-success',
        'warning' => '--bulma-warning',
        'danger' => '--bulma-danger',
        'light' => '--bulma-light',
        'dark' => '--bulma-dark',
        'body-bg' => '--bulma-body-background-color',
        'body-color' => '--bulma-body-color',
        'font-family' => '--bulma-family-primary',
        'radius' => '--bulma-radius',
    ];

    /**
     * Sass variables that need different handling
     */
    private const SASS_THEME_MAP = [
        'primary' => 'primary',
        'link' => 'link',
        'info' => 'info',
        'success' => 'success',
        'warning' => 'warning',
        'danger' => 'danger',
    ];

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
        return ['1.0.0', '0.9.4', '0.9.3', '0.9.2', '0.9.1', '0.9.0', '0.8.2', '0.7.5'];
    }

    /**
     * @inheritDoc
     */
    public function registerCss(bool $minified = true, bool $cdn = true): array
    {
        $suffix = $minified ? '.min.css' : '.css';

        if ($cdn) {
            return [self::CDN_BASE . $this->version . '/css/bulma' . $suffix];
        }

        return [self::LOCAL_BASE . '/' . $this->version . '/css/bulma' . $suffix];
    }

    /**
     * @inheritDoc
     */
    public function registerJs(bool $minified = true, bool $cdn = true): array
    {
        // Bulma is CSS-only, but we can include bulma-extensions if needed
        return [];
    }

    /**
     * @inheritDoc
     */
    public function getThemeVariables(array $themeConfig): string
    {
        $variables = [];

        foreach ($themeConfig as $key => $value) {
            if (isset(self::THEME_MAP[$key])) {
                $variables[] = self::THEME_MAP[$key] . ': ' . $value . ';';
            }
        }

        if (empty($variables)) {
            return '';
        }

        return ':root {' . "\n  " . implode("\n  ", $variables) . "\n}";
    }

    /**
     * Get Bulma-compatible theme as Sass variables
     * Useful for building custom Bulma versions
     *
     * @param array $themeConfig Theme configuration
     * @return string Sass variable declarations
     */
    public function getSassVariables(array $themeConfig): string
    {
        $variables = [];

        foreach ($themeConfig as $key => $value) {
            if (isset(self::SASS_THEME_MAP[$key])) {
                $variables[] = '$' . self::SASS_THEME_MAP[$key] . ': ' . $value . ';';
            }
        }

        if (empty($variables)) {
            return '';
        }

        return implode("\n", $variables);
    }

    /**
     * @inheritDoc
     */
    public function getMetaTags(): array
    {
        return [
            'viewport' => 'width=device-width, initial-scale=1',
            'description' => 'Bulma is a free, open source framework that provides ready-to-use frontend components.',
        ];
    }

    /**
     * @inheritDoc
     */
    public function getPreconnectUrls(): array
    {
        return [
            'https://cdn.jsdelivr.net',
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
    // Bulma is CSS-only, check if styles loaded
    var checkElement = document.querySelector('link[href*="bulma"]');
    if (!checkElement || checkElement.sheet && checkElement.sheet.cssRules.length === 0) {
        var link = document.createElement('link');
        link.rel = 'stylesheet';
        link.href = '{$localPath}';
        document.head.appendChild(link);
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
        // Bulma doesn't require JavaScript initialization
        // But we can add helper functions for common patterns
        return <<<JS
// Bulma initialization helpers
document.addEventListener('DOMContentLoaded', function() {
    // Initialize all dropdowns
    var dropdowns = document.querySelectorAll('.dropdown');
    dropdowns.forEach(function(dropdown) {
        dropdown.addEventListener('click', function(event) {
            event.stopPropagation();
            dropdown.classList.toggle('is-active');
        });
    });

    // Close dropdowns when clicking outside
    document.addEventListener('click', function(event) {
        dropdowns.forEach(function(dropdown) {
            if (!dropdown.contains(event.target)) {
                dropdown.classList.remove('is-active');
            }
        });
    });

    // Initialize burgers (hamburger menu toggle)
    var burgers = document.querySelectorAll('.navbar-burger');
    burgers.forEach(function(burger) {
        burger.addEventListener('click', function() {
            var target = document.getElementById(burger.dataset.target);
            burger.classList.toggle('is-active');
            target.classList.toggle('is-active');
        });
    });
});
JS;
    }

    /**
     * Get recommended Bulma extensions
     *
     * @return array Array of popular Bulma extensions
     */
    public function getRecommendedExtensions(): array
    {
        return [
            'bulma-calendar' => 'https://cdn.jsdelivr.net/npm/bulma-calendar@6.1.19/dist/bulma-calendar.min.css',
            'bulma-carousel' => 'https://cdn.jsdelivr.net/npm/bulma-carousel@4.0.24/dist/css/bulma-carousel.min.css',
            'bulma-checkradio' => 'https://cdn.jsdelivr.net/npm/bulma-checkradio@1.1.1/dist/css/bulma-checkradio.min.css',
            'bulma-pageloader' => 'https://cdn.jsdelivr.net/npm/bulma-pageloader@0.3.0/dist/css/bulma-pageloader.min.css',
            'bulma-slider' => 'https://cdn.jsdelivr.net/npm/bulma-slider@2.0.4/dist/css/bulma-slider.min.css',
            'bulma-steps' => 'https://cdn.jsdelivr.net/npm/bulma-steps@2.2.3/dist/css/bulma-steps.min.css',
            'bulma-switch' => 'https://cdn.jsdelivr.net/npm/bulma-switch@2.0.0/dist/css/bulma-switch.min.css',
            'bulma-tagsinput' => 'https://cdn.jsdelivr.net/npm/bulma-tagsinput@2.0.0/dist/css/bulma-tagsinput.min.css',
        ];
    }
}
