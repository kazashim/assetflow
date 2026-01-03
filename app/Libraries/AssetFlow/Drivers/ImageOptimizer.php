<?php

namespace App\Libraries\AssetFlow\Drivers;

/**
 * ImageOptimizer
 *
 * Provides automatic image optimization and format conversion for web assets.
 * Supports WebP conversion, compression, and lazy loading attributes.
 */
class ImageOptimizer
{
    /**
     * Configuration
     */
    private array $config = [
        'enabled' => true,
        'webp_quality' => 85,
        'jpeg_quality' => 85,
        'png_quality' => 85,
        'max_width' => 1920,
        'max_height' => 1080,
        'cache_dir' => 'writable/cache/assetflow/images',
        'serve_webp' => true,
        'lazy_loading' => true,
        'placeholder_size' => 20,
    ];

    /**
     * Supported image types
     */
    private const SUPPORTED_TYPES = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];

    /**
     * Constructor
     *
     * @param array $config Configuration options
     */
    public function __construct(array $config = [])
    {
        $this->config = array_merge($this->config, $config);
    }

    /**
     * Optimize an image and return optimized data
     *
     * @param string $sourcePath Path to source image
     * @param array $options Optimization options
     * @return array Optimization result with paths and attributes
     */
    public function optimize(string $sourcePath, array $options = []): array
    {
        if (!$this->config['enabled']) {
            return [
                'success' => false,
                'error' => 'Image optimization is disabled',
            ];
        }

        if (!file_exists($sourcePath)) {
            return [
                'success' => false,
                'error' => 'Source file not found',
            ];
        }

        $options = array_merge($this->config, $options);
        $imageInfo = getimagesize($sourcePath);

        if ($imageInfo === false) {
            return [
                'success' => false,
                'error' => 'Invalid image file',
            ];
        }

        $mimeType = $imageInfo['mime'];
        $originalSize = filesize($sourcePath);

        // Resize if necessary
        if ($options['max_width'] > 0 || $options['max_height'] > 0) {
            $sourcePath = $this->resizeImage($sourcePath, $imageInfo, $options);
            $imageInfo = getimagesize($sourcePath);
        }

        // Generate WebP version if enabled
        $webpPath = null;
        $webpSize = null;

        if ($options['serve_webp'] && in_array($mimeType, ['image/jpeg', 'image/png'])) {
            $webpPath = $this->generateWebP($sourcePath, $options['webp_quality']);
            $webpSize = $webpPath ? filesize($webpPath) : null;
        }

        return [
            'success' => true,
            'original' => [
                'path' => $sourcePath,
                'url' => $this->pathToUrl($sourcePath),
                'size' => $originalSize,
                'width' => $imageInfo[0],
                'height' => $imageInfo[1],
                'type' => $mimeType,
            ],
            'webp' => $webpPath ? [
                'path' => $webpPath,
                'url' => $this->pathToUrl($webpPath),
                'size' => $webpSize,
            ] : null,
            'optimization' => [
                'original_size' => $originalSize,
                'webp_size' => $webpSize,
                'savings' => $webpSize ? round((1 - $webpSize / $originalSize) * 100, 2) . '%' : '0%',
            ],
        ];
    }

    /**
     * Generate WebP version of an image
     *
     * @param string $sourcePath Source image path
     * @param int $quality WebP quality (0-100)
     * @return string|null WebP file path or null
     */
    private function generateWebP(string $sourcePath, int $quality): ?string
    {
        $webpPath = $this->getCachePath($sourcePath, 'webp');

        // Check cache
        if (file_exists($webpPath) && filemtime($webpPath) >= filemtime($sourcePath)) {
            return $webpPath;
        }

        // Ensure cache directory exists
        $cacheDir = dirname($webpPath);
        if (!is_dir($cacheDir)) {
            mkdir($cacheDir, 0755, true);
        }

        // Get image resource
        $image = $this->createImageFromPath($sourcePath);

        if ($image === false) {
            return null;
        }

        // Create WebP
        $result = imagewebp($image, $webpPath, $quality);
        imagedestroy($image);

        return $result ? $webpPath : null;
    }

    /**
     * Resize image if it exceeds max dimensions
     *
     * @param string $sourcePath Source image path
     * @param array $imageInfo Image dimensions
     * @param array $options Resize options
     * @return string Resized image path
     */
    private function resizeImage(string $sourcePath, array $imageInfo, array $options): string
    {
        [$width, $height] = $imageInfo;

        // Check if resize is needed
        if (($options['max_width'] > 0 && $width > $options['max_width']) ||
            ($options['max_height'] > 0 && $height > $options['max_height'])) {

            $newWidth = min($width, $options['max_width']);
            $newHeight = min($height, $options['max_height']);

            // Maintain aspect ratio
            if ($options['max_width'] > 0 && $options['max_height'] > 0) {
                $ratio = min($options['max_width'] / $width, $options['max_height'] / $height);
                $newWidth = round($width * $ratio);
                $newHeight = round($height * $ratio);
            } elseif ($options['max_width'] > 0) {
                $ratio = $options['max_width'] / $width;
                $newHeight = round($height * $ratio);
            } elseif ($options['max_height'] > 0) {
                $ratio = $options['max_height'] / $height;
                $newWidth = round($width * $ratio);
            }

            $resizedPath = $this->getCachePath($sourcePath, "{$newWidth}x{$newHeight}");

            // Check cache
            if (file_exists($resizedPath) && filemtime($resizedPath) >= filemtime($sourcePath)) {
                return $resizedPath;
            }

            // Create resized image
            $sourceImage = $this->createImageFromPath($sourcePath);

            if ($sourceImage === false) {
                return $sourcePath;
            }

            $resizedImage = imagescreatetruecolor($newWidth, $newHeight);

            // Handle transparency for PNG
            if (exif_imagetype($sourcePath) === IMAGETYPE_PNG) {
                imagealphablending($resizedImage, false);
                imagesavealpha($resizedImage, true);
                $transparent = imagecolorallocatealpha($resizedImage, 0, 0, 0, 127);
                imagefill($resizedImage, 0, 0, $transparent);
            }

            imagecopyresampled(
                $resizedImage,
                $sourceImage,
                0, 0, 0, 0,
                $newWidth, $newHeight,
                $width, $height
            );

            imagedestroy($sourceImage);

            // Ensure cache directory exists
            $cacheDir = dirname($resizedPath);
            if (!is_dir($cacheDir)) {
                mkdir($cacheDir, 0755, true);
            }

            // Save resized image
            $originalType = exif_imagetype($sourcePath);
            if ($originalType === IMAGETYPE_JPEG) {
                imagejpeg($resizedImage, $resizedPath, $this->config['jpeg_quality']);
            } elseif ($originalType === IMAGETYPE_PNG) {
                imagepng($resizedImage, $resizedPath, 9);
            } else {
                imagewebp($resizedImage, $resizedPath, $this->config['webp_quality']);
            }

            imagedestroy($resizedImage);

            return $resizedPath;
        }

        return $sourcePath;
    }

    /**
     * Create GD image resource from file path
     *
     * @param string $path File path
     * @return GdImage|false Image resource or false
     */
    private function createImageFromPath(string $path)
    {
        $type = exif_imagetype($path);

        switch ($type) {
            case IMAGETYPE_JPEG:
                return imagecreatefromjpeg($path);
            case IMAGETYPE_PNG:
                return imagecreatefrompng($path);
            case IMAGETYPE_WEBP:
                return imagecreatefromwebp($path);
            case IMAGETYPE_GIF:
                return imagecreatefromgif($path);
            default:
                return false;
        }
    }

    /**
     * Generate cache file path
     *
     * @param string $sourcePath Original file path
     * @param string $suffix Suffix for cache filename
     * @return string Cache file path
     */
    private function getCachePath(string $sourcePath, string $suffix): string
    {
        $baseName = basename($sourcePath);
        $extension = pathinfo($sourcePath, PATHINFO_EXTENSION);
        $baseNameWithoutExt = pathinfo($sourcePath, PATHINFO_FILENAME);

        $cacheDir = rtrim($this->config['cache_dir'], '/') . '/' . $suffix;
        $cacheFile = $baseNameWithoutExt . '_' . $suffix . '.' . $extension;

        return $cacheDir . '/' . $cacheFile;
    }

    /**
     * Convert file path to URL
     *
     * @param string $path File path
     * @return string URL
     */
    private function pathToUrl(string $path): string
    {
        $basePath = dirname(FCPATH);
        return str_replace($basePath, '', $path);
    }

    /**
     * Generate HTML img tag with optimization attributes
     *
     * @param string $src Image source
     * @param array $attributes HTML attributes
     * @param array $options Optimization options
     * @return string HTML img tag
     */
    public function renderImage(string $src, array $attributes = [], array $options = []): string
    {
        $options = array_merge($this->config, $options);

        // Build attributes
        $attrString = '';

        // Add lazy loading
        if ($options['lazy_loading'] && !isset($attributes['loading'])) {
            $attributes['loading'] = 'lazy';
        }

        // Add decoding async
        if (!isset($attributes['decoding'])) {
            $attributes['decoding'] = 'async';
        }

        // Add width and height if not provided
        if (!isset($attributes['width']) && !isset($attributes['height'])) {
            $imageInfo = @getimagesize($src);
            if ($imageInfo !== false) {
                $attributes['width'] = $imageInfo[0];
                $attributes['height'] = $imageInfo[1];
            }
        }

        foreach ($attributes as $name => $value) {
            if ($value !== null) {
                $attrString .= ' ' . $name . '="' . htmlspecialchars($value, ENT_QUOTES, 'UTF-8') . '"';
            }
        }

        // Generate srcset for responsive images if original image exists
        $srcset = $this->generateSrcSet($src, $options);
        if ($srcset) {
            $attrString .= ' srcset="' . htmlspecialchars($srcset, ENT_QUOTES, 'UTF-8') . '"';
        }

        return '<img src="' . htmlspecialchars($src, ENT_QUOTES, 'UTF-8') . '"' . $attrString . '>';
    }

    /**
     * Generate srcset for responsive images
     *
     * @param string $src Original image source
     * @param array $options Options including breakpoints
     * @return string|null srcset value or null
     */
    private function generateSrcSet(string $src, array $options): ?string
    {
        if (empty($options['breakpoints'])) {
            return null;
        }

        $srcsetParts = [];
        $basePath = pathinfo($src, PATHINFO_DIRNAME);
        $baseName = pathinfo($src, PATHINFO_FILENAME);
        $extension = pathinfo($src, PATHINFO_EXTENSION);

        foreach ($options['breakpoints'] as $width => $suffix) {
            $filename = $baseName . $suffix . '.' . $extension;
            $filePath = $basePath . '/' . $filename;

            if (file_exists($filePath)) {
                $srcsetParts[] = $filename . ' ' . $width . 'w';
            }
        }

        return empty($srcsetParts) ? null : implode(', ', $srcsetParts);
    }

    /**
     * Generate picture element with WebP support
     *
     * @param string $src Original image source
     * @param array $attributes Image attributes
     * @param array $options Optimization options
     * @return string HTML picture element
     */
    public function renderWithWebP(string $src, array $attributes = [], array $options = []): string
    {
        $webpSrc = $this->getWebPUrl($src);

        $attrString = '';
        foreach ($attributes as $name => $value) {
            if ($value !== null) {
                $attrString .= ' ' . $name . '="' . htmlspecialchars($value, ENT_QUOTES, 'UTF-8') . '"';
            }
        }

        $html = '<picture>' . "\n";
        $html .= '  <source srcset="' . htmlspecialchars($webpSrc ?? $src, ENT_QUOTES, 'UTF-8') . '" type="image/webp">' . "\n";
        $html .= '  <img src="' . htmlspecialchars($src, ENT_QUOTES, 'UTF-8') . '"' . $attrString . '>' . "\n";
        $html .= '</picture>';

        return $html;
    }

    /**
     * Get WebP URL for a given image
     *
     * @param string $src Original image source
     * @return string|null WebP URL or null
     */
    public function getWebPUrl(string $src): ?string
    {
        $extension = pathinfo($src, PATHINFO_EXTENSION);

        if (!in_array($extension, ['jpg', 'jpeg', 'png'])) {
            return null;
        }

        return preg_replace('/\.(jpg|jpeg|png)$/i', '.webp', $src);
    }

    /**
     * Check if browser supports WebP
     *
     * @param string $acceptHeader Accept header value
     * @return bool
     */
    public function browserSupportsWebP(string $acceptHeader = ''): bool
    {
        if (empty($acceptHeader)) {
            return false;
        }

        return strpos($acceptHeader, 'image/webp') !== false;
    }

    /**
     * Clear image cache
     *
     * @return array List of deleted files
     */
    public function clearCache(): array
    {
        $cacheDir = $this->config['cache_dir'];
        $deleted = [];

        if (is_dir($cacheDir)) {
            $files = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($cacheDir, \RecursiveDirectoryIterator::SKIP_DOTS)
            );

            foreach ($files as $file) {
                if ($file->isFile() && unlink($file->getPathname())) {
                    $deleted[] = $file->getPathname();
                }
            }
        }

        return $deleted;
    }

    /**
     * Get cache statistics
     *
     * @return array Cache statistics
     */
    public function getCacheStats(): array
    {
        $cacheDir = $this->config['cache_dir'];
        $totalSize = 0;
        $fileCount = 0;

        if (is_dir($cacheDir)) {
            $files = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($cacheDir, \RecursiveDirectoryIterator::SKIP_DOTS)
            );

            foreach ($files as $file) {
                if ($file->isFile()) {
                    $totalSize += $file->getSize();
                    $fileCount++;
                }
            }
        }

        return [
            'file_count' => $fileCount,
            'total_size' => $totalSize,
            'formatted_size' => $this->formatBytes($totalSize),
        ];
    }

    /**
     * Format bytes to human readable
     *
     * @param int $bytes Bytes
     * @return string Formatted size
     */
    private function formatBytes(int $bytes): string
    {
        $units = ['B', 'KB', 'MB', 'GB'];
        $i = 0;

        while ($bytes >= 1024 && $i < count($units) - 1) {
            $bytes /= 1024;
            $i++;
        }

        return round($bytes, 2) . ' ' . $units[$i];
    }

    /**
     * Update configuration
     *
     * @param array $config New configuration
     * @return self
     */
    public function setConfig(array $config): self
    {
        $this->config = array_merge($this->config, $config);
        return $this;
    }

    /**
     * Get current configuration
     *
     * @return array
     */
    public function getConfig(): array
    {
        return $this->config;
    }
}
