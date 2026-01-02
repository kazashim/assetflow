<?php

namespace App\Libraries\AssetFlow\Adapters;

use App\Libraries\AssetFlow\Interfaces\UiAdapterInterface;

/**
 * CyberPunk Adapter
 *
 * A creative adapter that implements futuristic cyberpunk UI design.
 * Features neon glows, glitch effects, and sci-fi aesthetics.
 * Perfect for gaming sites, tech startups, and futuristic applications.
 */
class CyberPunk implements UiAdapterInterface
{
    /**
     * Adapter name
     */
    private const NAME = 'CyberPunk UI';

    /**
     * Current version
     */
    private string $version = '1.0.0';

    /**
     * Local base path for assets
     */
    private const LOCAL_BASE = '/assets/vendor/cyberpunk';

    /**
     * CDN fallback URL
     */
    private const CDN_CSS = 'https://unpkg.com/cyberpunk-ui@1.0.0/dist/cyberpunk.min.css';

    /**
     * Global variable for detection
     */
    private const GLOBAL_VAR = 'cyberpunkUI';

    /**
     * Theme configuration mappings
     */
    private const THEME_MAP = [
        'neon-primary' => '--cyber-primary',
        'neon-secondary' => '--cyber-secondary',
        'neon-accent' => '--cyber-accent',
        'neon-success' => '--cyber-success',
        'neon-warning' => '--cyber-warning',
        'neon-danger' => '--cyber-danger',
        'font-family' => '--cyber-font-family',
        'glow-intensity' => '--cyber-glow-intensity',
    ];

    /**
     * Cyberpunk color palette
     */
    private const PALETTE = [
        'neon-pink' => '#ff00ff',
        'neon-blue' => '#00ffff',
        'neon-green' => '#00ff00',
        'neon-yellow' => '#ffff00',
        'neon-orange' => '#ff6600',
        'neon-purple' => '#bf00ff',
        'cyber-black' => '#0a0a0a',
        'cyber-dark' => '#1a1a2e',
        'cyber-grey' => '#2d2d44',
        'holo-white' => '#e0e0e0',
    ];

    /**
     * Preset color schemes
     */
    private const PRESETS = [
        'classic' => [
            'primary' => '#00ffff',
            'secondary' => '#ff00ff',
            'accent' => '#ffff00',
        ],
        'matrix' => [
            'primary' => '#00ff00',
            'secondary' => '#003300',
            'accent' => '#00ff00',
        ],
        'synthwave' => [
            'primary' => '#ff6ec7',
            'secondary' => '#7b2cbf',
            'accent' => '#ffe6f2',
        ],
        'tokyo' => [
            'primary' => '#ff0055',
            'secondary' => '#00ff9d',
            'accent' => '#ffff00',
        ],
        'arctic' => [
            'primary' => '#00d4ff',
            'secondary' => '#ffffff',
            'accent' => '#ff6b6b',
        ],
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

        return [self::LOCAL_BASE . '/cyberpunk' . $suffix];
    }

    /**
     * @inheritDoc
     */
    public function registerJs(bool $minified = true, bool $cdn = true): array
    {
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

        // Check for preset
        $preset = $themeConfig['preset'] ?? null;
        if ($preset && isset(self::PRESETS[$preset])) {
            $p = self::PRESETS[$preset];
            $variables[] = '--cyber-primary: ' . $p['primary'] . ';';
            $variables[] = '--cyber-secondary: ' . $p['secondary'] . ';';
            $variables[] = '--cyber-accent: ' . $p['accent'] . ';';
        }

        if (empty($variables)) {
            // Default cyberpunk theme
            return <<<CSS
:root {
  --cyber-primary: #00ffff;
  --cyber-secondary: #ff00ff;
  --cyber-accent: #ffff00;
  --cyber-success: #00ff00;
  --cyber-warning: #ff6600;
  --cyber-danger: #ff0044;
  --cyber-font-family: 'Orbitron', 'Rajdhani', 'Segoe UI', sans-serif;
  --cyber-glow-intensity: 0.8;
  --cyber-bg-dark: #0a0a0a;
  --cyber-bg-panel: #1a1a2e;
  --cyber-border-color: rgba(0, 255, 255, 0.3);
}
CSS;
        }

        return ':root {' . "\n  " . implode("\n  ", $variables) . "\n}";
    }

    /**
     * Generate glitch text effect
     *
     * @param string $text Text to display
     * @param string $tag HTML tag to use
     * @return string HTML
     */
    public function generateGlitchText(string $text, string $tag = 'h1'): string
    {
        $safeText = htmlspecialchars($text, ENT_QUOTES, 'UTF-8');

        return <<<HTML
<{$tag} class="cyber-glitch" data-text="{$safeText}">{$safeText}</{$tag}>
HTML;
    }

    /**
     * Generate neon button
     *
     * @param string $text Button text
     * @param string $url Button URL
     * @param array $options Button options
     * @return string HTML
     */
    public function generateNeonButton(string $text, string $url = '#', array $options = []): string
    {
        $class = 'cyber-btn';
        if (isset($options['variant'])) {
            $class .= ' cyber-btn-' . $options['variant'];
        }
        if (isset($options['size'])) {
            $class .= ' cyber-btn-' . $options['size'];
        }

        $safeText = htmlspecialchars($text, ENT_QUOTES, 'UTF-8');

        return "<a href=\"{$url}\" class=\"{$class}\">{$safeText}</a>";
    }

    /**
     * Generate HUD panel
     *
     * @param string $title Panel title
     * @param string $content Panel content
     * @param array $options Panel options
     * @return string HTML
     */
    public function generateHudPanel(string $title, string $content, array $options = []): string
    {
        $class = 'cyber-hud-panel';
        if (isset($options['variant'])) {
            $class .= ' cyber-hud-panel-' . $options['variant'];
        }

        $safeTitle = htmlspecialchars($title, ENT_QUOTES, 'UTF-8');

        return <<<HTML
<div class="{$class}">
  <div class="cyber-hud-header">
    <span class="cyber-hud-corner top-left"></span>
    <span class="cyber-hud-title">{$safeTitle}</span>
    <span class="cyber-hud-corner top-right"></span>
  </div>
  <div class="cyber-hud-content">{$content}</div>
  <div class="cyber-hud-footer">
    <span class="cyber-hud-corner bottom-left"></span>
    <span class="cyber-hud-status">● ONLINE</span>
    <span class="cyber-hud-corner bottom-right"></span>
  </div>
</div>
HTML;
    }

    /**
     * @inheritDoc
     */
    public function getMetaTags(): array
    {
        return [
            'viewport' => 'width=device-width, initial-scale=1',
            'theme-color' => '#0a0a0a',
        ];
    }

    /**
     * @inheritDoc
     */
    public function getPreconnectUrls(): array
    {
        return [
            'https://unpkg.com',
            'https://fonts.gstatic.com',
        ];
    }

    /**
     * @inheritDoc
     */
    public function getBodyAttributes(): array
    {
        return [
            'class' => 'cyber-body',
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
    var checkElement = document.querySelector('link[href*="cyberpunk"]');
    if (!checkElement || checkElement.sheet && checkElement.sheet.cssRules.length === 0) {
        var link = document.createElement('link');
        link.rel = 'stylesheet';
        link.href = '{$localPath}';
        document.head.appendChild(link);
        console.log('CyberPunk UI loaded from local fallback');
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
// CyberPunk UI initialization and effects
document.addEventListener('DOMContentLoaded', function() {
    // Initialize glitch text effects
    initGlitchEffects();

    // Initialize scanline overlay
    createScanlines();

    // Initialize holographic elements
    initHolographicEffects();

    // Initialize interactive hover effects
    initHoverEffects();

    // Add typing effect to elements with .cyber-type class
    initTypingEffects();
});

function initGlitchEffects() {
    var glitchElements = document.querySelectorAll('.cyber-glitch');
    glitchElements.forEach(function(el) {
        // Clone for glitch effect
        var cloneTop = el.cloneNode(true);
        var cloneBottom = el.cloneNode(true);
        cloneTop.classList.add('glitch-layer', 'glitch-top');
        cloneBottom.classList.add('glitch-layer', 'glitch-bottom');
        el.appendChild(cloneTop);
        el.appendChild(cloneBottom);
    });
}

function createScanlines() {
    if (document.querySelector('.cyber-scanlines')) return;

    var scanlines = document.createElement('div');
    scanlines.className = 'cyber-scanlines';
    scanlines.innerHTML = '<div class="scanline"></div><div class="scanline"></div><div class="scanline"></div>';
    scanlines.style.cssText = 'position:fixed;top:0;left:0;width:100%;height:100%;pointer-events:none;z-index:999999;overflow:hidden;';

    var style = document.createElement('style');
    style.textContent = '.cyber-scanlines {background:linear-gradient(to bottom,rgba(255,255,255,0),rgba(255,255,255,0) 50%,rgba(0,0,0,0.2) 50%,rgba(0,0,0,0.2));background-size:100% 4px;}.scanline {position:absolute;width:100%;height:2px;background:rgba(0,255,255,0.3);animation:scanline 3s linear infinite;}.scanline:nth-child(2){animation-delay:1s;opacity:0.5;}.scanline:nth-child(3){animation-delay:2s;opacity:0.3;}@keyframes scanline{0%{top:-10px;}100%{top:100vh;}}';
    document.head.appendChild(style);
    document.body.appendChild(scanlines);
}

function initHolographicEffects() {
    var holoElements = document.querySelectorAll('.cyber-holo, .cyber-hud-panel');
    holoElements.forEach(function(el) {
        el.addEventListener('mousemove', function(e) {
            var rect = el.getBoundingClientRect();
            var x = (e.clientX - rect.left) / rect.width - 0.5;
            var y = (e.clientY - rect.top) / rect.height - 0.5;
            el.style.transform = 'perspective(1000px) rotateY(' + (x * 10) + 'deg) rotateX(' + (-y * 10) + 'deg)';
        });

        el.addEventListener('mouseleave', function() {
            el.style.transform = 'perspective(1000px) rotateY(0) rotateX(0)';
        });
    });
}

function initHoverEffects() {
    var buttons = document.querySelectorAll('.cyber-btn');
    buttons.forEach(function(btn) {
        btn.addEventListener('mouseenter', function() {
            this.style.boxShadow = '0 0 20px var(--cyber-primary), 0 0 40px var(--cyber-secondary)';
        });
        btn.addEventListener('mouseleave', function() {
            this.style.boxShadow = '';
        });
    });
}

function initTypingEffects() {
    var typeElements = document.querySelectorAll('.cyber-type');
    typeElements.forEach(function(el) {
        var text = el.dataset.text || el.textContent;
        var speed = parseInt(el.dataset.speed) || 50;
        el.textContent = '';
        el.style.borderRight = '2px solid var(--cyber-primary)';

        var i = 0;
        function type() {
            if (i < text.length) {
                el.textContent += text.charAt(i);
                i++;
                setTimeout(type, speed);
            } else {
                el.style.borderRight = 'none';
            }
        }
        type();
    });
}
JS;
    }

    /**
     * Get available color presets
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
