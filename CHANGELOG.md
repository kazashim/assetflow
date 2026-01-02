# Changelog

All notable changes to AssetFlow will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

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
