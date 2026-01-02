<?php

namespace App\Libraries\AssetFlow\Adapters;

use App\Libraries\AssetFlow\Interfaces\UiAdapterInterface;

/**
 * RetroNES Adapter
 *
 * A creative adapter that provides 8-bit NES-style UI components.
 * Perfect for retro gaming websites, pixel art projects, or nostalgic interfaces.
 */
class RetroNES implements UiAdapterInterface
{
    /**
     * Adapter name
     */
    private const NAME = 'Retro NES.css';

    /**
     * Current version
     */
    private string $version = '2.3.0';

    /**
     * CDN base URL for NES.css
     */
    private const CDN_CSS = 'https://cdn.jsdelivr.net/npm/nes.css@2.3.0/css/nes.min.css';

    /**
     * CDN URL for Press Start 2P font
     */
    private const CDN_FONT = 'https://fonts.googleapis.com/css2?family=Press+Start+2P&display=swap';

    /**
     * Local base path
     */
    private const LOCAL_BASE = '/assets/vendor/nes-css';

    /**
     * Global variable for detection
     */
    private const GLOBAL_VAR = 'nes';

    /**
     * Theme colors (NES palette)
     */
    private const THEME_MAP = [
        'primary' => '--primary-color',
        'secondary' => '--secondary-color',
        'success' => '--success-color',
        'warning' => '--warning-color',
        'error' => '--error-color',
        'font-family' => '--font-family',
    ];

    /**
     * NES color palette
     */
    private const PALETTE = [
        'black' => '#000000',
        'white' => '#ffffff',
        'grey' => '#7c7c7c',
        'red' => '#880000',
        'orange' => '#ff7700',
        'yellow' => '#eedd00',
        'green' => '#00cc00',
        'blue' => '#0000bb',
        'purple' => '#a800f0',
        'pink' => '#ff99cc',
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
        return ['2.3.0', '2.2.1', '2.2.0', '2.1.0', '2.0.0'];
    }

    /**
     * @inheritDoc
     */
    public function registerCss(bool $minified = true, bool $cdn = true): array
    {
        $assets = [];

        if ($cdn) {
            $assets[] = self::CDN_CSS;
            $assets[] = self::CDN_FONT;
            return $assets;
        }

        $assets[] = self::LOCAL_BASE . '/nes.min.css';
        $assets[] = self::LOCAL_BASE . '/fonts/PressStart2P.css';

        return $assets;
    }

    /**
     * @inheritDoc
     */
    public function registerJs(bool $minified = true, bool $cdn = true): array
    {
        // NES.css is CSS-only, but we can include interactive elements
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
            // Default retro theme
            return <<<CSS
:root {
  --primary-color: #fe4e00;
  --secondary-color: #ff0055;
  --success-color: #00cc00;
  --warning-color: #eedd00;
  --error-color: #880000;
  --font-family: 'Press Start 2P', cursive;
}
CSS;
        }

        return ':root {' . "\n  " . implode("\n  ", $variables) . "\n}";
    }

    /**
     * @inheritDoc
     */
    public function getMetaTags(): array
    {
        return [
            'viewport' => 'width=device-width, initial-scale=1',
            'theme-color' => '#000000',
        ];
    }

    /**
     * @inheritDoc
     */
    public function getPreconnectUrls(): array
    {
        return [
            'https://cdn.jsdelivr.net',
            'https://fonts.gstatic.com',
        ];
    }

    /**
     * @inheritDoc
     */
    public function getBodyAttributes(): array
    {
        return [
            'class' => 'nes-container is-dark with-title',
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
    var checkElement = document.querySelector('link[href*="nes.css"]');
    if (!checkElement || checkElement.sheet && checkElement.sheet.cssRules.length === 0) {
        var link = document.createElement('link');
        link.rel = 'stylesheet';
        link.href = '{$localPath}';
        document.head.appendChild(link);
        console.log('NES.css loaded from local fallback');
    }

    // Check font loading
    if (document.fonts && document.fonts.check) {
        if (!document.fonts.check('10px "Press Start 2P"')) {
            var fontLink = document.createElement('link');
            fontLink.rel = 'stylesheet';
            fontLink.href = 'https://fonts.googleapis.com/css2?family=Press+Start+2P&display=swap';
            document.head.appendChild(fontLink);
        }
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
// NES.css initialization and retro effects
document.addEventListener('DOMContentLoaded', function() {
    // Retro scanline effect overlay
    var scanline = document.createElement('div');
    scanline.style.cssText = 'position:fixed;top:0;left:0;width:100%;height:100%;pointer-events:none;background:linear-gradient(rgba(18,16,16,0)50%,rgba(0,0,0,0.25)50%),linear-gradient(90deg,rgba(255,0,0,0.06),rgba(0,255,0,0.02),rgba(0,0,255,0.06));background-size:100% 2px,3px 100%;z-index:999999;';
    document.body.appendChild(scanline);

    // Add click sound effect class
    document.body.addEventListener('click', function(e) {
        var target = e.target.nes-btn;
        if (target) {
            // Play retro click sound (optional)
            console.log('Retro click!');
        }
    });

    // Initialize NES dialogs
    var dialogs = document.querySelectorAll('.nes-dialog');
    dialogs.forEach(function(dialog) {
        dialog.showModal = dialog.showModal || function() {
            dialog.style.display = 'block';
            dialog.classList.add('is-open');
        };
        dialog.close = dialog.close || function() {
            dialog.style.display = 'none';
            dialog.classList.remove('is-open');
        };
    });
});
JS;
    }

    /**
     * Get NES color palette
     *
     * @return array
     */
    public function getColorPalette(): array
    {
        return self::PALETTE;
    }

    /**
     * Get pixel art avatars available in NES.css
     *
     * @return array
     */
    public function getAvatars(): array
    {
        return [
            'mario', 'luigi', 'yoshi', 'peach', 'bowser', 'kirby',
            'pikachu', 'bulbasaur', 'charmander', 'squirtle',
            'link', 'zelda', 'samus', 'master-sword',
        ];
    }

    /**
     * Get available NES.css icons
     *
     * @return array
     */
    public function getIcons(): array
    {
        return [
            'github', 'twitter', 'facebook', 'instagram', 'youtube', 'twitch',
            'heart', 'star', 'share', 'loading', 'close', 'check', 'plus', 'minus',
            'arrow-left', 'arrow-right', 'arrow-up', 'arrow-down',
            'gamepad', 'keyboard', 'mouse', 'disc', 'tape', 'battery', 'wifi',
        ];
    }
}
