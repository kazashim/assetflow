<?php

namespace App\Libraries\AssetFlow\Drivers;

use App\Libraries\AssetFlow\Drivers\Minifier;

/**
 * AssetBundler
 *
 * Provides asset concatenation and bundling functionality for CSS and JavaScript files.
 * Combines multiple source files into optimized bundles for production deployments.
 */
class AssetBundler
{
    /**
     * Bundle configuration
     */
    private array $bundles = [];

    /**
     * Output directory for bundled assets
     */
    private string $outputDir = 'public/assets/dist';

    /**
     * Minifier instance
     */
    private Minifier $minifier;

    /**
     * Environment mode
     */
    private string $environment = 'development';

    /**
     * Manifest file path
     */
    private string $manifestPath = 'public/assets/dist/manifest.json';

    /**
     * Build statistics
     */
    private array $stats = [
        'bundles' => 0,
        'files_processed' => 0,
        'total_original_size' => 0,
        'total_minified_size' => 0,
        'time' => 0,
    ];

    /**
     * Constructor
     *
     * @param array $bundles Bundle configuration
     * @param array $config Additional configuration
     */
    public function __construct(array $bundles = [], array $config = [])
    {
        $this->bundles = $bundles;
        $this->minifier = new Minifier([
            'css' => ($config['minify_css'] ?? true),
            'js' => ($config['minify_js'] ?? true),
        ]);

        $this->outputDir = $config['output_dir'] ?? $this->outputDir;
        $this->manifestPath = $config['manifest_path'] ?? $this->manifestPath;
        $this->environment = $config['environment'] ?? 'development';
    }

    /**
     * Build all configured bundles
     *
     * @param bool $forceRebuild Force rebuild even if files haven't changed
     * @return array Build results with statistics
     */
    public function buildAll(bool $forceRebuild = false): array
    {
        $startTime = microtime(true);
        $results = [];
        $manifest = $this->loadManifest();

        // Ensure output directory exists
        if (!is_dir($this->outputDir)) {
            mkdir($this->outputDir, 0755, true);
        }

        foreach ($this->bundles as $bundleName => $bundleConfig) {
            $type = $bundleConfig['type'] ?? 'css';
            $files = $bundleConfig['files'] ?? [];
            $outputFile = $bundleConfig['output'] ?? "{$bundleName}.{$type}";

            $result = $this->buildBundle($bundleName, $files, $type, $outputFile, $manifest, $forceRebuild);
            $results[$bundleName] = $result;

            if ($result['success']) {
                $manifest[$outputFile] = [
                    'file' => $result['output_file'],
                    'hash' => $result['hash'],
                    'size' => $result['size'],
                    'original_size' => $result['original_size'],
                    'created_at' => date('c'),
                ];
            }
        }

        // Save manifest
        $this->saveManifest($manifest);

        $this->stats['bundles'] = count($results);
        $this->stats['time'] = round(microtime(true) - $startTime, 4);
        $this->stats['manifest_updated'] = true;

        return [
            'success' => true,
            'results' => $results,
            'stats' => $this->stats,
            'manifest' => $manifest,
        ];
    }

    /**
     * Build a single bundle
     *
     * @param string $name Bundle name
     * @param array $files Source files
     * @param string $type Asset type (css or js)
     * @param string $outputFile Output filename
     * @param array $manifest Existing manifest
     * @param bool $forceRebuild Force rebuild
     * @return array Build result
     */
    private function buildBundle(string $name, array $files, string $type, string $outputFile, array $manifest, bool $forceRebuild): array
    {
        $outputPath = rtrim($this->outputDir, '/') . '/' . $outputFile;

        // Check if bundle needs rebuilding
        if (!$forceRebuild && isset($manifest[$outputFile])) {
            $lastHash = $manifest[$outputFile]['hash'] ?? null;
            $currentHash = $this->calculateFilesHash($files);

            if ($lastHash === $currentHash && file_exists($outputPath)) {
                return [
                    'success' => true,
                    'skipped' => true,
                    'message' => 'Bundle is up to date',
                    'output_file' => $outputFile,
                    'hash' => $lastHash,
                ];
            }
        }

        // Combine all files
        $combinedContent = '';
        $originalSize = 0;
        $fileList = [];

        foreach ($files as $file) {
            $filePath = $this->resolveFilePath($file);

            if (!file_exists($filePath)) {
                return [
                    'success' => false,
                    'error' => "File not found: {$filePath}",
                    'file' => $file,
                ];
            }

            $content = file_get_contents($filePath);
            $originalSize += strlen($content);
            $fileList[] = $file;

            // Add separator for JS files
            if ($type === 'js') {
                $content .= ";\n";
            }

            $combinedContent .= $content;
        }

        // Minify content
        if ($this->environment === 'production') {
            if ($type === 'css') {
                $minifiedContent = $this->minifier->minifyCss($combinedContent);
            } else {
                $minifiedContent = $this->minifier->minifyJs($combinedContent);
            }
        } else {
            $minifiedContent = $combinedContent;
        }

        // Calculate hash
        $hash = hash('md5', $minifiedContent);
        $hashedFilename = $this->addHashToFilename($outputFile, $hash);

        // Determine output path
        $hashedOutputPath = rtrim($this->outputDir, '/') . '/' . $hashedFilename;

        // Write files
        file_put_contents($outputPath, $minifiedContent);
        file_put_contents($hashedOutputPath, $minifiedContent);

        // Update stats
        $this->stats['files_processed'] += count($files);
        $this->stats['total_original_size'] += $originalSize;
        $this->stats['total_minified_size'] += strlen($minifiedContent);

        return [
            'success' => true,
            'skipped' => false,
            'output_file' => $hashedFilename,
            'hash' => $hash,
            'size' => strlen($minifiedContent),
            'original_size' => $originalSize,
            'files' => $fileList,
            'compression' => $originalSize > 0
                ? round((1 - strlen($minifiedContent) / $originalSize) * 100, 2) . '%'
                : '0%',
        ];
    }

    /**
     * Calculate hash for a list of files
     *
     * @param array $files List of file paths
     * @return string MD5 hash
     */
    private function calculateFilesHash(array $files): string
    {
        $hashes = [];

        foreach ($files as $file) {
            $filePath = $this->resolveFilePath($file);
            if (file_exists($filePath)) {
                $hashes[] = md5_file($filePath) . filesize($filePath);
            }
        }

        return md5(implode('|', $hashes));
    }

    /**
     * Resolve file path from various formats
     *
     * @param string $file File path or glob pattern
     * @return string Resolved file path
     */
    private function resolveFilePath(string $file): string
    {
        // Handle glob patterns
        if (strpos($file, '*') !== false) {
            $matches = glob($file);
            return $matches[0] ?? $file;
        }

        return $file;
    }

    /**
     * Add hash to filename
     *
     * @param string $filename Original filename
     * @param string $hash Hash to add
     * @return string Filename with hash
     */
    private function addHashToFilename(string $filename, string $hash): string
    {
        $extension = pathinfo($filename, PATHINFO_EXTENSION);
        $baseName = pathinfo($filename, PATHINFO_FILENAME);

        return "{$baseName}.{$hash}.{$extension}";
    }

    /**
     * Load existing manifest
     *
     * @return array Manifest data
     */
    private function loadManifest(): array
    {
        if (file_exists($this->manifestPath)) {
            $content = file_get_contents($this->manifestPath);
            return json_decode($content, true) ?? [];
        }

        return [];
    }

    /**
     * Save manifest file
     *
     * @param array $manifest Manifest data
     * @return bool Success status
     */
    private function saveManifest(array $manifest): bool
    {
        return file_put_contents(
            $this->manifestPath,
            json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)
        ) !== false;
    }

    /**
     * Get manifest for a specific file
     *
     * @param string $file Original filename
     * @return string|null Versioned filename or null
     */
    public function getVersionedFile(string $file): ?string
    {
        $manifest = $this->loadManifest();

        if (isset($manifest[$file])) {
            return '/' . $this->outputDir . '/' . $manifest[$file]['file'];
        }

        // Try to find by hashed filename
        foreach ($manifest as $original => $data) {
            if (strpos($data['file'], $file) !== false) {
                return '/' . $this->outputDir . '/' . $data['file'];
            }
        }

        return null;
    }

    /**
     * Get bundle URL for production use
     *
     * @param string $bundleName Bundle name
     * @return string|null Asset URL or null if not found
     */
    public function getBundleUrl(string $bundleName): ?string
    {
        if (!isset($this->bundles[$bundleName])) {
            return null;
        }

        $bundleConfig = $this->bundles[$bundleName];
        $outputFile = $bundleConfig['output'] ?? "{$bundleName}.{$bundleConfig['type'] ?? 'css'}";

        return $this->getVersionedFile($outputFile);
    }

    /**
     * Get all bundles
     *
     * @return array Bundle configuration
     */
    public function getBundles(): array
    {
        return $this->bundles;
    }

    /**
     * Add a bundle configuration
     *
     * @param string $name Bundle name
     * @param array $config Bundle configuration
     * @return self
     */
    public function addBundle(string $name, array $config): self
    {
        $this->bundles[$name] = $config;
        return $this;
    }

    /**
     * Get build statistics
     *
     * @return array Statistics
     */
    public function getStats(): array
    {
        $stats = $this->stats;
        $stats['compression_ratio'] = $stats['total_original_size'] > 0
            ? round((1 - $stats['total_minified_size'] / $stats['total_original_size']) * 100, 2) . '%'
            : '0%';

        return $stats;
    }

    /**
     * Clean old bundled files
     *
     * @param int $keepLatest Number of latest versions to keep
     * @return array List of deleted files
     */
    public function cleanOldBundles(int $keepLatest = 5): array
    {
        $deleted = [];
        $distDir = rtrim($this->outputDir, '/');

        if (!is_dir($distDir)) {
            return $deleted;
        }

        // Get all hashed files
        $files = glob($distDir . '/*.css') + glob($distDir + '/*.js');
        $hashedFiles = [];

        foreach ($files as $file) {
            $basename = basename($file);
            if (preg_match('/\.[a-f0-9]{32}\.(css|js)$/', $basename)) {
                $hashedFiles[] = [
                    'path' => $file,
                    'mtime' => filemtime($file),
                    'basename' => $basename,
                ];
            }
        }

        // Sort by modification time (newest first)
        usort($hashedFiles, function ($a, $b) {
            return $b['mtime'] - $a['mtime'];
        });

        // Keep latest and delete rest
        foreach ($hashedFiles as $index => $file) {
            if ($index >= $keepLatest) {
                if (unlink($file['path'])) {
                    $deleted[] = $file['path'];
                }
            }
        }

        return $deleted;
    }

    /**
     * Analyze bundle sizes
     *
     * @return array Analysis results
     */
    public function analyze(): array
    {
        $manifest = $this->loadManifest();
        $analysis = [];

        foreach ($manifest as $original => $data) {
            $analysis[] = [
                'bundle' => $original,
                'versioned_file' => $data['file'],
                'size' => $this->formatSize($data['size']),
                'original_size' => $this->formatSize($data['original_size']),
                'savings' => $data['original_size'] > 0
                    ? round((1 - $data['size'] / $data['original_size']) * 100, 2) . '%'
                    : '0%',
            ];
        }

        return [
            'bundles' => $analysis,
            'total_size' => $this->formatSize(
                array_sum(array_column($analysis, 'original_size') ?? [0])
            ),
            'total_compressed' => $this->formatSize(
                array_sum(array_column($analysis, 'size') ?? [0])
            ),
        ];
    }

    /**
     * Format bytes to human readable size
     *
     * @param int $bytes Bytes
     * @return string Formatted size
     */
    private function formatSize(int $bytes): string
    {
        $units = ['B', 'KB', 'MB', 'GB'];
        $i = 0;

        while ($bytes >= 1024 && $i < count($units) - 1) {
            $bytes /= 1024;
            $i++;
        }

        return round($bytes, 2) . ' ' . $units[$i];
    }
}
