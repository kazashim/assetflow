# Changelog

All notable changes to AssetFlow will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [2.0.0] - 2026-01-03

### Added

- Advanced production optimization features for high-performance web applications
- Asset bundling system for combining multiple CSS and JavaScript files into optimized bundles
- Cache busting implementation with support for content hash, query string, and filename strategies
- Image optimization engine with automatic WebP conversion, lazy loading, and responsive image generation
- Critical CSS extraction for improved first contentful paint and Core Web Vitals scores
- Security headers management including Content Security Policy (CSP), HSTS, and X-frame options
- ComponentBridge adapter for seamless Vue.js and React integration within CodeIgniter views
- Enhanced driver architecture supporting modular feature expansion
- Comprehensive nonce-based CSP support for enhanced script and style security
- AVIF image format support alongside WebP for next-generation image optimization

### Features

- Asset bundling with intelligent dependency ordering and source map generation
- Configurable cache busting strategies for different deployment requirements
- Responsive image generation with configurable breakpoints and sizes attributes
- Automatic image format conversion with quality control for WebP and AVIF outputs
- Critical CSS extraction with multiple strategies (size, viewport, hybrid)
- HTTP security headers with comprehensive CSP directive support
- Server-side rendering support for Vue.js and React components
- Component hydration configuration for optimal client-side interactivity
- Preset security configurations for common deployment scenarios

### Advanced Configuration

- New AssetBundler driver class for managing asset concatenation and optimization
- New ImageOptimizer driver class for image processing and format conversion
- New CriticalCssLoader driver class for above-fold CSS extraction
- New SecurityHeaders driver class for CSP and security header generation
- Extended AssetManager with methods for all advanced feature APIs
- ComponentBridge adapter supporting both Vue 2/3 and React frameworks
- Bundle definition and registration APIs for organizing related assets
- Image rendering API with responsive srcset generation
- Security header nonce generation and management

### Performance

- Reduced HTTP requests through asset bundling
- Improved page load times through critical CSS inlining
- Smaller page weights through WebP/AVIF image optimization
- Better caching through content hash-based cache busting
- Improved Core Web Vitals scores through optimized rendering
- Faster subsequent page loads through efficient caching strategies

### Security

- Content Security Policy with full directive support
- Nonce-based script and style whitelisting
- HTTP Strict Transport Security configuration
- X-Frame-Options clickjacking protection
- X-Content-Type-Options MIME sniffing prevention
- Referrer Policy configuration
- Permissions Policy for controlling browser features

### Documentation

- Updated README with comprehensive advanced features documentation
- Extended user guide with practical examples for all new features
- API reference documentation for all new driver classes and methods
- ComponentBridge integration guide for Vue.js and React
- Security headers configuration guide with best practices
- Performance optimization guide for production deployments

## [1.0.0] - 2026-01-03

### Added

- Initial release of AssetFlow library for CodeIgniter 4
- Support for 7 UI framework adapters:
  - Bootstrap 5 adapter with full JS bundle support
  - Tailwind CSS adapter with Play CDN integration
  - Bulma CSS adapter with Flexbox framework
  - Materialize adapter with Material Design components
  - RetroNES adapter for 8-bit NES-style UI
  - GlassUI adapter for glassmorphism design
  - CyberPunk adapter for futuristic cyberpunk aesthetics
- Adapter pattern architecture for extensible framework support
- Smart caching system with multiple backend support (file, Redis, Memcached)
- CSS and JavaScript minification
- CDN support with automatic fallback to local assets
- Comprehensive theming engine with preset themes
- Version management for all supported frameworks
- Automatic meta tag and preconnect URL generation
- Framework initialization scripts for interactive components

### Features

- Simple adapter switching via configuration or code
- Runtime theming with framework-specific CSS variables
- Additional custom CSS and JavaScript asset registration
- Environment-based configuration (development/production)
- Cache invalidation and statistics tracking
- PSR-4 autoloading for CodeIgniter 4 compatibility
- Comprehensive test suite with Playwright browser tests

### Documentation

- Complete user guide with installation and usage examples
- Packagist deployment guide
- API reference documentation
- Adapter-specific configuration examples
- Troubleshooting guide

### Requirements

- PHP 7.4 or higher
- CodeIgniter 4.0 or higher
- Composer for installation

### License

This package is licensed under the MIT license.
