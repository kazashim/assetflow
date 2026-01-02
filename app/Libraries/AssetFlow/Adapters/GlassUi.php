<?php

namespace App\Libraries\AssetFlow\Adapters;

use App\Libraries\AssetFlow\Interfaces\UiAdapterInterface;

/**
 * GlassUI Adapter
 *
 * A creative adapter that implements modern glassmorphism UI design.
 * Features translucent backgrounds, blur effects, and gradient overlays.
 * Perfect for modern, sleek interfaces with depth and dimension.
 */
class GlassUi implements UiAdapterInterface
{
    /**
     * Adapter name
     */
    private const NAME = 'GlassUI';

    /**
     * Current version
     */
    private string $version = '1.0.0';

    /**
     * Local base path for assets
     */
    private const LOCAL_BASE = '/assets/vendor/glass-ui';

    /**
     * CDN fallback URL
     */
    private const CDN_CSS = 'https://unpkg.com/glass-ui@1.0.0/dist/glass-ui.min.css';

    /**
     * Global variable for detection
     */
    private const GLOBAL_VAR = 'glassUI';

    /**
     * Default glassmorphism preset
     */
    private const PRESETS = [
        'frost' => [
            'background' => 'rgba(255, 255, 255, 0.1)',
            'backdrop-filter' => 'blur(10px)',
            'border' => 'rgba(255, 255, 255, 0.2)',
            'shadow' => '0 8px 32px 0 rgba(31, 38, 135, 0.37)',
        ],
        'ice' => [
            'background' => 'rgba(255, 255, 255, 0.15)',
            'backdrop-filter' => 'blur(15px)',
            'border' => 'rgba(255, 255, 255, 0.3)',
            'shadow' => '0 8px 32px 0 rgba(255, 255, 255, 0.1)',
        ],
        'dark' => [
            'background' => 'rgba(0, 0, 0, 0.3)',
            'backdrop-filter' => 'blur(12px)',
            'border' => 'rgba(255, 255, 255, 0.1)',
            'shadow' => '0 8px 32px 0 rgba(0, 0, 0, 0.5)',
        ],
        'neon' => [
            'background' => 'rgba(255, 255, 255, 0.05)',
            'backdrop-filter' => 'blur(20px)',
            'border' => 'rgba(255, 255, 255, 0.2)',
            'shadow' => '0 0 20px rgba(255, 255, 255, 0.3)',
        ],
    ];

    /**
     * Theme configuration mappings
     */
    private const THEME_MAP = [
        'primary' => '--glass-primary',
        'secondary' => '--glass-secondary',
        'accent' => '--glass-accent',
        'background' => '--glass-background',
        'border' => '--glass-border',
        'font-family' => '--glass-font-family',
    ];

    /**
     * Default color palette for glass effects
     */
    private const PALETTE = [
        'crystal-blue' => 'rgba(137, 180, 250, 0.3)',
        'crystal-purple' => 'rgba(192, 132, 252, 0.3)',
        'crystal-pink' => 'rgba(250, 178, 206, 0.3)',
        'crystal-green' => 'rgba(166, 227, 161, 0.3)',
        'crystal-orange' => 'rgba(254, 202, 202, 0.3)',
        'crystal-teal' => 'rgba(94, 234, 212, 0.3)',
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
        return ['1.0.0', '0.9.0', '0.8.0'];
    }

    /**
     * @inheritDoc
     */
    public function registerCss(bool $minified = true, bool $cdn = true): array
    {
        $suffix = $minified ? '.min.css' : '.css';

        if ($cdn) {
            return [self::CDN_CSS];
        }

        return [self::LOCAL_BASE . '/glass-ui' . $suffix];
    }

    /**
     * @inheritDoc
     */
    public function registerJs(bool $minified = true, bool $cdn = true): array
    {
        // GlassUI is primarily CSS-based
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

        // Add glass preset if specified
        $preset = $themeConfig['preset'] ?? 'frost';
        if (isset(self::PRESETS[$preset])) {
            $p = self::PRESETS[$preset];
            $variables[] = '--glass-bg: ' . $p['background'] . ';';
            $variables[] = '--glass-blur: ' . $p['backdrop-filter'] . ';';
            $variables[] = '--glass-border-color: ' . $p['border'] . ';';
            $variables[] = '--glass-shadow: ' . $p['shadow'] . ';';
        }

        if (empty($variables)) {
            // Default glass theme
            return <<<CSS
:root {
  --glass-primary: #89b4fa;
  --glass-secondary: #cba6f7;
  --glass-accent: #f9e2af;
  --glass-background: rgba(255, 255, 255, 0.1);
  --glass-blur: blur(10px);
  --glass-border: rgba(255, 255, 255, 0.2);
  --glass-shadow: 0 8px 32px 0 rgba(31, 38, 135, 0.37);
  --glass-font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
}
CSS;
        }

        return ':root {' . "\n  " . implode("\n  ", $variables) . "\n}";
    }

    /**
     * Generate glass card HTML structure
     *
     * @param string $content Card content
     * @param array $options Card options
     * @return string HTML
     */
    public function generateCard(string $content, array $options = []): string
    {
        $class = 'glass-card';
        if (isset($options['variant'])) {
            $class .= ' glass-card-' . $options['variant'];
        }
        if (isset($options['interactive'])) {
            $class .= ' glass-card-interactive';
        }

        $style = '';
        if (isset($options['background'])) {
            $style = 'style="background: ' . $options['background'] . '"';
        }

        return "<div class=\"{$class}\" {$style}>\n  <div class=\"glass-card-content\">{$content}</div>\n</div>";
    }

    /**
     * Generate glass button HTML
     *
     * @param string $text Button text
     * @param string $url Button URL
     * @param array $options Button options
     * @return string HTML
     */
    public function generateButton(string $text, string $url = '#', array $options = []): string
    {
        $class = 'glass-btn';
        if (isset($options['variant'])) {
            $class .= ' glass-btn-' . $options['variant'];
        }
        if (isset($options['size'])) {
            $class .= ' glass-btn-' . $options['size'];
        }

        return "<a href=\"{$url}\" class=\"{$class}\">{$text}</a>";
    }

    /**
     * @inheritDoc
     */
    public function getMetaTags(): array
    {
        return [
            'viewport' => 'width=device-width, initial-scale=1',
            'theme-color' => '#1a1a2e',
        ];
    }

    /**
     * @inheritDoc
     */
    public function getPreconnectUrls(): array
    {
        return [
            'https://unpkg.com',
        ];
    }

    /**
     * @inheritDoc
     */
    public function getBodyAttributes(): array
    {
        return [
            'class' => 'glass-body',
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
    var checkElement = document.querySelector('link[href*="glass-ui"]');
    if (!checkElement || checkElement.sheet && checkElement.sheet.cssRules.length === 0) {
        var link = document.createElement('link');
        link.rel = 'stylesheet';
        link.href = '{$localPath}';
        document.head.appendChild(link);
        console.log('GlassUI loaded from local fallback');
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
// GlassUI initialization and interactive effects
document.addEventListener('DOMContentLoaded', function() {
    // Add gradient orb animations
    createGradientOrbs();

    // Initialize glass card hover effects
    initGlassCards();

    // Add parallax effect to glass elements
    initParallaxEffect();
});

function createGradientOrbs() {
    var orbContainer = document.createElement('div');
    orbContainer.className = 'gradient-orb-container';
    orbContainer.style.cssText = 'position:fixed;top:0;left:0;width:100%;height:100%;overflow:hidden;z-index:-1;pointer-events:none;';

    var colors = [
        'rgba(137, 180, 250, 0.4)',
        'rgba(192, 132, 252, 0.4)',
        'rgba(249, 226, 175, 0.3)',
        'rgba(166, 227, 161, 0.3)',
    ];

    for (var i = 0; i < 4; i++) {
        var orb = document.createElement('div');
        orb.className = 'gradient-orb orb-' + (i + 1);
        orb.style.cssText = 'position:absolute;border-radius:50%;filter:blur(60px);animation:floatOrb ' + (15 + i * 5) + 's ease-in-out infinite;width:' + (300 + i * 100) + 'px;height:' + (300 + i * 100) + 'px;background:' + colors[i] + ';left:' + (i * 25) + '%;top:' + (i * 20) + '%;';
        orbContainer.appendChild(orb);
    }

    document.body.insertBefore(orbContainer, document.body.firstChild);

    // Add animation keyframes
    var style = document.createElement('style');
    style.textContent = '@keyframes floatOrb {0%,100%{transform:translate(0,0) scale(1);}33%{transform:translate(30px,-50px) scale(1.1);}66%{transform:translate(-20px,20px) scale(0.9);}}';
    document.head.appendChild(style);
}

function initGlassCards() {
    var cards = document.querySelectorAll('.glass-card');
    cards.forEach(function(card) {
        card.addEventListener('mousemove', function(e) {
            var rect = card.getBoundingClientRect();
            var x = e.clientX - rect.left;
            var y = e.clientY - rect.top;
            var centerX = rect.width / 2;
            var centerY = rect.height / 2;
            var rotateX = (y - centerY) / 20;
            var rotateY = (centerX - x) / 20;
            card.style.transform = 'perspective(1000px) rotateX(' + rotateX + 'deg) rotateY(' + rotateY + 'deg) scale(1.02)';
        });

        card.addEventListener('mouseleave', function() {
            card.style.transform = 'perspective(1000px) rotateX(0) rotateY(0) scale(1)';
        });
    });
}

function initParallaxEffect() {
    var glassElements = document.querySelectorAll('.glass-card, .glass-btn');
    window.addEventListener('scroll', function() {
        var scrollY = window.scrollY;
        glassElements.forEach(function(el, index) {
            el.style.transform = 'translateY(' + (scrollY * (index + 1) * 0.02) + 'px)';
        });
    }, { passive: true });
}
JS;
    }

    /**
     * Get available glass presets
     *
     * @return array
     */
    public function getPresets(): array
    {
        return array_keys(self::PRESETS);
    }

    /**
     * Get color palette
     *
     * @return array
     */
    public function getColorPalette(): array
    {
        return self::PALETTE;
    }
}
