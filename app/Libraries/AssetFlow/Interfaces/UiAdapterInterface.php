<?php

namespace App\Libraries\AssetFlow\Interfaces;

/**
 * UiAdapterInterface
 *
 * Contract for UI framework adapters in the AssetFlow library.
 * All adapters must implement these methods to ensure consistent behavior.
 */
interface UiAdapterInterface
{
    /**
     * Get the adapter name
     *
     * @return string
     */
    public function getName(): string;

    /**
     * Get the adapter version
     *
     * @return string
     */
    public function getVersion(): string;

    /**
     * Set the adapter version
     *
     * @param string $version
     * @return self
     */
    public function setVersion(string $version): self;

    /**
     * Get available versions for this adapter
     *
     * @return array
     */
    public function getAvailableVersions(): array;

    /**
     * Register CSS assets
     *
     * @param bool $minified Whether to use minified versions
     * @param bool $cdn Whether to use CDN URLs
     * @return array Array of CSS URL/paths
     */
    public function registerCss(bool $minified = true, bool $cdn = true): array;

    /**
     * Register JavaScript assets
     *
     * @param bool $minified Whether to use minified versions
     * @param bool $cdn Whether to use CDN URLs
     * @return array Array of JS URL/paths
     */
    public function registerJs(bool $minified = true, bool $cdn = true): array;

    /**
     * Get theme variables as CSS custom properties
     *
     * @param array $themeConfig Theme configuration array
     * @return string CSS variables string
     */
    public function getThemeVariables(array $themeConfig): string;

    /**
     * Get required meta tags for this framework
     *
     * @return array Array of meta tag key-value pairs
     */
    public function getMetaTags(): array;

    /**
     * Get preconnect URLs for CDN optimization
     *
     * @return array Array of URLs to preconnect
     */
    public function getPreconnectUrls(): array;

    /**
     * Get required HTML attributes for body or common elements
     *
     * @return array Array of attribute key-value pairs
     */
    public function getBodyAttributes(): array;

    /**
     * Get CDN fallback script for offline resilience
     *
     * @param string $localPath Local path to fallback file
     * @param string $globalVar Global variable to check
     * @return string JavaScript code for fallback
     */
    public function getCdnFallback(string $localPath, string $globalVar): string;

    /**
     * Get adapter-specific initialization code
     *
     * @return string JavaScript code for initialization
     */
    public function getInitScript(): string;
}
