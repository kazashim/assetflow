<?php

namespace App\Libraries\AssetFlow\Adapters;

use App\Libraries\AssetFlow\Interfaces\UiAdapterInterface;

/**
 * Materialize CSS Adapter
 *
 * Provides asset registration and theming for Materialize CSS framework.
 * A modern responsive front-end material design framework.
 */
class Materialize implements UiAdapterInterface
{
    /**
     * Adapter name
     */
    private const NAME = 'Materialize CSS';

    /**
     * Current version
     */
    private string $version = '1.0.0';

    /**
     * CDN base URL
     */
    private const CDN_BASE = 'https://cdnjs.cloudflare.com/ajax/libs/materialize/';

    /**
     * Local base path
     */
    private const LOCAL_BASE = '/assets/vendor/materialize';

    /**
     * Global variable for CDN detection
     */
    private const GLOBAL_VAR = 'M';

    /**
     * Theme variable mappings
     */
    private const THEME_MAP = [
        'primary' => '--primary-color',
        'secondary' => '--secondary-color',
        'success' => '--success-color',
        'error' => '--error-color',
        'link-color' => '--link-color',
        'body-bg' => '--body-background-color',
        'body-color' => '--body-text-color',
        'font-family' => '--font-family',
    ];

    /**
     * Material Design color palette
     */
    private const PALETTE = [
        'red' => '#F44336',
        'pink' => '#E91E63',
        'purple' => '#9C27B0',
        'deep-purple' => '#673AB7',
        'indigo' => '#3F51B5',
        'blue' => '#2196F3',
        'light-blue' => '#03A9F4',
        'cyan' => '#00BCD4',
        'teal' => '#009688',
        'green' => '#4CAF50',
        'light-green' => '#8BC34A',
        'lime' => '#CDDC39',
        'yellow' => '#FFEB3B',
        'amber' => '#FFC107',
        'orange' => '#FF9800',
        'deep-orange' => '#FF5722',
        'brown' => '#795548',
        'grey' => '#9E9E9E',
        'blue-grey' => '#607D8B',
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
        return ['1.0.0', '1.0.0-rc.2', '1.0.0-rc.1', '0.100.2', '0.100.1'];
    }

    /**
     * @inheritDoc
     */
    public function registerCss(bool $minified = true, bool $cdn = true): array
    {
        $suffix = $minified ? '.min.css' : '.css';

        if ($cdn) {
            return [
                self::CDN_BASE . $this->version . '/css/materialize' . $suffix,
            ];
        }

        return [self::LOCAL_BASE . '/' . $this->version . '/css/materialize' . $suffix];
    }

    /**
     * @inheritDoc
     */
    public function registerJs(bool $minified = true, bool $cdn = true): array
    {
        $suffix = $minified ? '.min.js' : '.js';
        $assets = [];

        if ($cdn) {
            $assets[] = self::CDN_BASE . $this->version . '/js/materialize' . $suffix;
            return $assets;
        }

        return [self::LOCAL_BASE . '/' . $this->version . '/js/materialize' . $suffix];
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
     * Generate Material Design color theme
     *
     * @param string $colorName Color name from palette
     * @param string $shade 'lighten-5', 'lighten-4', ..., 'darken-4', 'accent-1' to 'accent-4'
     * @return string CSS variable
     */
    public function getColorTheme(string $colorName, string $shade = 'base'): string
    {
        if (!isset(self::PALETTE[$colorName])) {
            return '';
        }

        $variables = [];

        // Base color
        $variables['primary'] = '--md-' . $colorName . ': ' . self::PALETTE[$colorName] . ';';

        // Various shades (simplified)
        $shades = [
            'lighten-5' => 0.95,
            'lighten-4' => 0.80,
            'lighten-3' => 0.70,
            'lighten-2' => 0.60,
            'lighten-1' => 0.40,
            'darken-1' => -0.20,
            'darken-2' => -0.40,
            'darken-3' => -0.60,
            'darken-4' => -0.80,
        ];

        if (isset($shades[$shade])) {
            $baseColor = self::PALETTE[$colorName];
            $factor = $shades[$shade];

            // Parse hex and adjust
            $r = hexdec(substr($baseColor, 1, 2));
            $g = hexdec(substr($baseColor, 3, 2));
            $b = hexdec(substr($baseColor, 5, 2));

            if ($factor > 0) {
                $r = min(255, round($r + (255 - $r) * $factor));
                $g = min(255, round($g + (255 - $g) * $factor));
                $b = min(255, round($b + (255 - $b) * $factor));
            } else {
                $r = round($r * (1 + $factor));
                $g = round($g * (1 + $factor));
                $b = round($b * (1 + $factor));
            }

            $adjustedColor = sprintf('#%02x%02x%02x', $r, $g, $b);
            $variables['shade'] = '--md-' . $colorName . '-' . $shade . ': ' . $adjustedColor . ';';
        }

        return implode("\n  ", $variables);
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
            'https://cdnjs.cloudflare.com',
        ];
    }

    /**
     * @inheritDoc
     */
    public function getBodyAttributes(): array
    {
        return [
            'class' => 'grey lighten-4',
        ];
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
            console.log('Materialize loaded from local fallback');
            // Re-initialize Materialize components
            if (typeof M !== 'undefined') {
                M.AutoInit();
            }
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
        return <<<JS
// Materialize initialization
document.addEventListener('DOMContentLoaded', function() {
    // Auto-init all components
    if (typeof M !== 'undefined') {
        M.AutoInit();
    }

    // Initialize parallax
    var parallaxElements = document.querySelectorAll('.parallax');
    parallaxElements.forEach(function(el) {
        new M.Parallax(el);
    });

    // Initialize sliders
    var sliderElements = document.querySelectorAll('.slider');
    sliderElements.forEach(function(el) {
        new M.Slider(el, {
            indicators: true,
            height: 400,
            interval: 5000
        });
    });

    // Initialize modals
    var modalElements = document.querySelectorAll('.modal');
    modalElements.forEach(function(el) {
        new M.Modal(el);
    });

    // Initialize sidenav
    var sidenavElements = document.querySelectorAll('.sidenav');
    sidenavElements.forEach(function(el) {
        new M.Sidenav(el);
    });

    // Initialize chips
    var chipElements = document.querySelectorAll('.chips');
    chipElements.forEach(function(el) {
        new M.Chips(el);
    });

    // Initialize datepickers
    var datepickerElements = document.querySelectorAll('.datepicker');
    datepickerElements.forEach(function(el) {
        new M.Datepicker(el);
    });

    // Initialize timepickers
    var timepickerElements = document.querySelectorAll('.timepicker');
    timepickerElements.forEach(function(el) {
        new M.Timepicker(el);
    });

    // Initialize select
    var selectElements = document.querySelectorAll('select');
    selectElements.forEach(function(el) {
        if (!el.classList.contains('browser-default')) {
            new M.FormSelect(el);
        }
    });

    // Initialize scrollspy
    var scrollspyElements = document.querySelectorAll('.scrollspy');
    scrollspyElements.forEach(function(el) {
        new M.ScrollSpy(el);
    });

    // Initialize taps
    var tapTargetElements = document.querySelectorAll('.tap-target');
    tapTargetElements.forEach(function(el) {
        new M.TapTarget(el);
    });
});
JS;
    }

    /**
     * Get available Material Design colors
     *
     * @return array
     */
    public function getColorPalette(): array
    {
        return self::PALETTE;
    }
}
