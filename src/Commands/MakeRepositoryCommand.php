<?php

namespace Jeishanul\RepositoryGenerator\Commands;

use Illuminate\Console\GeneratorCommand;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\File;

class MakeRepositoryCommand extends GeneratorCommand
{
    protected $signature = 'make:repository {name : The name of the repository} {--force : Create the class even if it already exists}';
    protected $description = 'Create a new repository and interface with auto-binding';
    protected $type = 'Repository';

    protected function getStub(): string
    {
        return $this->resolveStubPath('/Stubs/repository.stub');
    }

    protected function getInterfaceStub(): string
    {
        return $this->resolveStubPath('/Stubs/repository.interface.stub');
    }

    protected function resolveStubPath(string $stub): string
    {
        return __DIR__ . $stub;
    }

    protected function getDefaultNamespace($rootNamespace): string
    {
        return $rootNamespace . '\Repositories';
    }

    protected function buildClass($name): string
    {
        $stub = file_get_contents($this->getStub());
        $className = basename($this->getNameInput());  // Extract base class name

        return Str::of($stub)
            ->replace('{{ namespace }}', $this->getNamespace($name))
            ->replace('{{ rootNamespace }}', $this->rootNamespace())
            ->replace('{{ name }}', $className . 'Repository')
            ->replace('{{ relativeName }}', $className)
            ->replace('{{ lowercase(name) }}', Str::kebab($className))
            ->__toString();
    }

    public function handle(): int
    {
        $nameInput = $this->getNameInput();
        $className = basename($nameInput);
        $subNamespace = Str::of($nameInput)->beforeLast($className)->trim('\\');
        $rootNamespace = $this->rootNamespace();

        // Interface
        $interfaceNamespace = $rootNamespace . '\Interfaces' . ($subNamespace ? '\\' . $subNamespace : '');
        $interfaceFullName = $interfaceNamespace . '\\' . $className . 'Interface';
        $interfacePath = $this->getTypedPath($interfaceFullName, 'Interfaces');

        if (! $this->createFile($interfacePath, $this->buildInterface($interfaceFullName))) {
            return static::INVALID;
        }

        // Repository
        $repoNamespace = $rootNamespace . '\Repositories' . ($subNamespace ? '\\' . $subNamespace : '');
        $repoFullName = $repoNamespace . '\\' . $className . 'Repository';
        $repoPath = $this->getPath($repoFullName);

        if (! $this->createFile($repoPath, $this->buildClass($nameInput))) {
            return static::INVALID;
        }

        // Bind
        $this->bindInServiceProvider($interfaceFullName, $repoFullName);

        return static::SUCCESS;
    }

    protected function createFile(string $path, string $content): bool
    {
        $dir = pathinfo($path, PATHINFO_DIRNAME);
        if (! $this->makeDirectory($dir)) {
            return false;
        }

        if ((! $this->option('force') && File::exists($path))) {
            $this->error("File {$path} already exists!");
            return false;
        }

        file_put_contents($path, $content);
        $this->info("Created {$this->type}: {$path}");

        return true;
    }

    protected function buildInterface(string $fullName): string
    {
        $stub = file_get_contents($this->getInterfaceStub());
        $className = Str::of($fullName)->afterLast('\\');

        return Str::of($stub)
            ->replace('{{ namespace }}', Str::before($fullName, '\\' . $className))
            ->replace('{{ name }}', $className)
            ->replace('{{ lowercase(name) }}', Str::kebab(Str::before($className, 'Interface')))
            ->__toString();
    }

    protected function getTypedPath(string $name, string $type = 'Repositories'): string
    {
        $path = Str::after($name, $this->rootNamespace() . '\\' . $type . '\\');
        return $this->laravel['path'] . "/{$type}/" . str_replace('\\', '/', $path) . '.php';
    }

    protected function bindInServiceProvider(string $interface, string $concrete): void
    {
        $providerPath = $this->laravel['path'] . '/Providers/AppServiceProvider.php';
        if (!File::exists($providerPath)) {
            $this->error('AppServiceProvider.php not found!');
            return;
        }

        $content = File::get($providerPath);
        $bindLine = "\n        \$this->app->bind({$interface}::class, {$concrete}::class);";

        $pattern = '/(public function register\(\)\s*\{(?:\s|.)*?)(\s* })/s';  // Corrected: (\s*})
        if (preg_match($pattern, $content, $matches)) {
            $updated = $matches[1] . $bindLine . $matches[2];
            $content = preg_replace($pattern, $updated, $content);
            File::put($providerPath, $content);
            $this->info("Added binding: {$interface} => {$concrete}");
        } else {
            $this->warn('register() method not found or malformed. Binding skipped.');
        }
    }
}