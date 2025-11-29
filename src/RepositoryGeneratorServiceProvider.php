<?php

namespace Jeishanul\RepositoryGenerator;

use Illuminate\Support\ServiceProvider;
use Jeishanul\RepositoryGenerator\Commands\MakeRepositoryCommand;

class RepositoryGeneratorServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([
                MakeRepositoryCommand::class,
            ]);
        }
    }

    public function register(): void
    {
        // Optional: Bind any package services here if needed.
    }
}