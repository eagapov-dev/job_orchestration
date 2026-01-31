<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\File;
use ReflectionClass;

class HandlersController extends Controller
{
    /**
     * List all available job handlers.
     */
    public function index(): JsonResponse
    {
        $handlersPath = app_path('Jobs/Handlers');
        $handlers = [];

        $this->scanDirectory($handlersPath, 'App\\Jobs\\Handlers', $handlers);

        return response()->json([
            'data' => $handlers,
        ]);
    }

    /**
     * Recursively scan directory for handler classes.
     */
    private function scanDirectory(string $path, string $namespace, array &$handlers): void
    {
        if (!File::isDirectory($path)) {
            return;
        }

        $files = File::files($path);

        foreach ($files as $file) {
            if ($file->getExtension() !== 'php') {
                continue;
            }

            $className = $file->getFilenameWithoutExtension();
            $fullClass = $namespace . '\\' . $className;

            // Skip base classes and interfaces
            if (in_array($className, ['BaseJobHandler', 'JobHandlerInterface'])) {
                continue;
            }

            if (!class_exists($fullClass)) {
                continue;
            }

            $reflection = new ReflectionClass($fullClass);

            // Skip abstract classes
            if ($reflection->isAbstract()) {
                continue;
            }

            // Must extend BaseJobHandler
            if (!$reflection->isSubclassOf('App\\Jobs\\Handlers\\BaseJobHandler')) {
                continue;
            }

            // Extract category from namespace
            $category = $this->extractCategory($namespace);

            // Get default properties
            $handler = $reflection->newInstanceWithoutConstructor();
            $defaultQueue = $this->getProtectedProperty($reflection, $handler, 'queue');
            $defaultTimeout = $this->getProtectedProperty($reflection, $handler, 'timeout');

            $handlers[] = [
                'class' => $fullClass,
                'name' => $className,
                'category' => $category,
                'description' => $this->extractDescription($reflection),
                'default_queue' => $defaultQueue,
                'default_timeout' => $defaultTimeout,
            ];
        }

        // Scan subdirectories
        $directories = File::directories($path);
        foreach ($directories as $directory) {
            $dirName = basename($directory);
            $subNamespace = $namespace . '\\' . $dirName;
            $this->scanDirectory($directory, $subNamespace, $handlers);
        }
    }

    /**
     * Extract category from namespace.
     */
    private function extractCategory(string $namespace): ?string
    {
        $parts = explode('\\', $namespace);
        $handlersIndex = array_search('Handlers', $parts);

        if ($handlersIndex !== false && isset($parts[$handlersIndex + 1])) {
            return $parts[$handlersIndex + 1];
        }

        return null;
    }

    /**
     * Get protected property value from handler.
     */
    private function getProtectedProperty(ReflectionClass $reflection, object $handler, string $property): mixed
    {
        if (!$reflection->hasProperty($property)) {
            return null;
        }

        $prop = $reflection->getProperty($property);
        $prop->setAccessible(true);

        return $prop->getValue($handler);
    }

    /**
     * Extract description from class docblock.
     */
    private function extractDescription(ReflectionClass $reflection): ?string
    {
        $docComment = $reflection->getDocComment();

        if (!$docComment) {
            return null;
        }

        // Remove /** and */ and clean up
        $docComment = preg_replace('/^\/\*\*|\*\/$/s', '', $docComment);
        $lines = explode("\n", $docComment);

        foreach ($lines as $line) {
            $line = trim(preg_replace('/^\s*\*\s?/', '', $line));
            // Skip empty lines and @annotations
            if ($line && !str_starts_with($line, '@')) {
                return $line;
            }
        }

        return null;
    }
}
