<?php

namespace App\Services\Plugins;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class PluginManager
{
    protected string $pluginPath;
    protected array $loadedPlugins = [];

    public function __construct()
    {
        $this->pluginPath = base_path('plugins');
    }

    /**
     * Discover all available plugins
     */
    public function discover(): array
    {
        $plugins = [];

        if (!File::isDirectory($this->pluginPath)) {
            return $plugins;
        }

        $directories = File::directories($this->pluginPath);

        foreach ($directories as $directory) {
            $manifestPath = $directory . '/plugin.json';

            if (File::exists($manifestPath)) {
                $manifest = json_decode(File::get($manifestPath), true);

                if ($this->validateManifest($manifest)) {
                    $plugins[$manifest['id']] = [
                        'id' => $manifest['id'],
                        'name' => $manifest['name'],
                        'version' => $manifest['version'],
                        'description' => $manifest['description'] ?? '',
                        'author' => $manifest['author'] ?? 'Unknown',
                        'path' => $directory,
                        'enabled' => $this->isEnabled($manifest['id']),
                        'type' => $manifest['type'] ?? 'general',
                    ];
                }
            }
        }

        return $plugins;
    }

    /**
     * Load a plugin
     */
    public function load(string $pluginId): bool
    {
        $plugins = $this->discover();

        if (!isset($plugins[$pluginId])) {
            return false;
        }

        $plugin = $plugins[$pluginId];
        $bootstrapFile = $plugin['path'] . '/bootstrap.php';

        if (File::exists($bootstrapFile)) {
            try {
                require_once $bootstrapFile;
                $this->loadedPlugins[$pluginId] = $plugin;
                return true;
            } catch (\Exception $e) {
                Log::error("Failed to load plugin {$pluginId}: " . $e->getMessage());
                return false;
            }
        }

        return false;
    }

    /**
     * Enable a plugin
     */
    public function enable(string $pluginId): bool
    {
        $plugins = $this->discover();

        if (!isset($plugins[$pluginId])) {
            return false;
        }

        $plugin = $plugins[$pluginId];

        // Run migrations if any
        $this->runMigrations($plugin, 'up');

        // Update enabled status
        $enabledPlugins = config('plugins.enabled', []);
        $enabledPlugins[] = $pluginId;

        // Store in database
        \App\Models\Plugin::updateOrCreate(
            ['plugin_id' => $pluginId],
            ['is_enabled' => true, 'version' => $plugin['version']]
        );

        // Load the plugin
        $this->load($pluginId);

        return true;
    }

    /**
     * Disable a plugin
     */
    public function disable(string $pluginId): bool
    {
        $plugins = $this->discover();

        if (!isset($plugins[$pluginId])) {
            return false;
        }

        $plugin = $plugins[$pluginId];

        // Run down migrations if any
        $this->runMigrations($plugin, 'down');

        // Update database
        \App\Models\Plugin::where('plugin_id', $pluginId)
            ->update(['is_enabled' => false]);

        return true;
    }

    /**
     * Install a plugin from a ZIP file
     */
    public function install(string $zipPath): array
    {
        $extractPath = $this->pluginPath . '/temp_' . Str::random(10);

        try {
            // Extract ZIP
            $zip = new \ZipArchive;
            if ($zip->open($zipPath) !== true) {
                throw new \Exception('Failed to open ZIP file');
            }
            $zip->extractTo($extractPath);
            $zip->close();

            // Find plugin.json
            $manifestPath = $this->findManifest($extractPath);
            if (!$manifestPath) {
                throw new \Exception('Invalid plugin: missing plugin.json');
            }

            $manifest = json_decode(File::get($manifestPath), true);

            if (!$this->validateManifest($manifest)) {
                throw new \Exception('Invalid plugin manifest');
            }

            // Move to final location
            $finalPath = $this->pluginPath . '/' . $manifest['id'];
            if (File::isDirectory($finalPath)) {
                File::deleteDirectory($finalPath);
            }

            File::moveDirectory(dirname($manifestPath), $finalPath);
            File::deleteDirectory($extractPath);

            return [
                'success' => true,
                'plugin' => $this->discover()[$manifest['id']] ?? null,
            ];
        } catch (\Exception $e) {
            // Cleanup
            if (File::isDirectory($extractPath)) {
                File::deleteDirectory($extractPath);
            }

            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Uninstall a plugin
     */
    public function uninstall(string $pluginId): bool
    {
        $this->disable($pluginId);

        $pluginPath = $this->pluginPath . '/' . $pluginId;

        if (File::isDirectory($pluginPath)) {
            File::deleteDirectory($pluginPath);
        }

        \App\Models\Plugin::where('plugin_id', $pluginId)->delete();

        return true;
    }

    /**
     * Get loaded plugins
     */
    public function getLoadedPlugins(): array
    {
        return $this->loadedPlugins;
    }

    /**
     * Check if plugin is enabled
     */
    protected function isEnabled(string $pluginId): bool
    {
        return \App\Models\Plugin::where('plugin_id', $pluginId)
            ->where('is_enabled', true)
            ->exists();
    }

    /**
     * Validate plugin manifest
     */
    protected function validateManifest(?array $manifest): bool
    {
        if (!$manifest) {
            return false;
        }

        $required = ['id', 'name', 'version'];

        foreach ($required as $field) {
            if (!isset($manifest[$field])) {
                return false;
            }
        }

        return true;
    }

    /**
     * Find manifest file in extracted directory
     */
    protected function findManifest(string $path): ?string
    {
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($path)
        );

        foreach ($iterator as $file) {
            if ($file->getFilename() === 'plugin.json') {
                return $file->getPathname();
            }
        }

        return null;
    }

    /**
     * Run plugin migrations
     */
    protected function runMigrations(array $plugin, string $direction): void
    {
        $migrationPath = $plugin['path'] . '/migrations';

        if (!File::isDirectory($migrationPath)) {
            return;
        }

        // Run migrations using Artisan
        if ($direction === 'up') {
            \Illuminate\Support\Facades\Artisan::call('migrate', [
                '--path' => str_replace(base_path(), '', $migrationPath),
                '--force' => true,
            ]);
        }
    }
}