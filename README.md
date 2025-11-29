# Laravel Repository Generator

[![Latest Version on Packagist](https://img.shields.io/packagist/v/jeishanul/laravel-repository-generator.svg?style=flat-square)](https://packagist.org/packages/jeishanul/laravel-repository-generator)
[![GitHub Code Style Action](https://img.shields.io/github/actions/workflow/status/jeishanul/laravel-repository-generator/check-style.yml?label=code%20style)](https://github.com/jeishanul/laravel-repository-generator/actions?query=workflow%3A"Check+Code+Style")
[![Total Downloads](https://img.shields.io/packagist/dt/jeishanul/laravel-repository-generator.svg?style=flat-square)](https://packagist.org/packages/jeishanul/laravel-repository-generator)

A simple Laravel Artisan command to scaffold the Repository pattern: generates an Interface in `app/Interfaces`, a concrete Repository in `app/Repositories`, and auto-binds them in `AppServiceProvider.php`. Supports nested namespaces (e.g., `Api\Admin\User`).

## Features
- Generates CRUD-ready Interface and Repository classes.
- Handles nested paths (e.g., `app/Interfaces/Api/Admin/UserInterface.php`).
- Automatic IoC binding for dependency injection.
- Overwrite protection with `--force` flag.
- Compatible with Laravel 10, 11, and 12.

## Installation

You can install the package via Composer:

```bash
composer require jeishanul/laravel-repository-generator
```

The package will auto-discover its service provider. If not, add it manually to `config/app.php` under `providers`:

```php
'providers' => [
    // ...
    Jeishanul\RepositoryGenerator\RepositoryGeneratorServiceProvider::class,
],
```

## Usage

Run the command to generate files for a given repository:

```bash
php artisan make:repository User
```

Or with nested namespaces:

```bash
php artisan make:repository Api\Admin\User
```

### Options
- `--force`: Overwrite existing files.

### Generated Files
For `php artisan make:repository Api\Admin\User`:

1. **Interface**: `app/Interfaces/Api/Admin/UserInterface.php`
   ```php
   <?php

   namespace App\Interfaces\Api\Admin;

   interface UserInterface
   {
       /**
        * Get all users.
        */
       public function all();

       /**
        * Find a user by ID.
        */
       public function find($id);

       /**
        * Create a new user.
        */
       public function create(array $data);

       /**
        * Update a user.
        */
       public function update($id, array $data);

       /**
        * Delete a user.
        */
       public function delete($id);
   }
   ```

2. **Repository**: `app/Repositories/Api/Admin/UserRepository.php`
   ```php
   <?php

   namespace App\Repositories\Api\Admin;

   use App\Interfaces\Api\Admin\UserInterface;
   use App\Models\User;
   use Illuminate\Database\Eloquent\Collection;

   class UserRepository implements UserInterface
   {
       protected $model;

       public function __construct(User $model)
       {
           $this->model = $model;
       }

       public function all(): Collection
       {
           return $this->model->all();
       }

       public function find($id)
       {
           return $this->model->findOrFail($id);
       }

       public function create(array $data): User
       {
           return $this->model->create($data);
       }

       public function update($id, array $data): bool
       {
           $model = $this->find($id);
           return $model->update($data);
       }

       public function delete($id): bool
       {
           $model = $this->find($id);
           return $model->delete();
       }
   }
   ```

3. **Auto-Binding**: Appended to `app/Providers/AppServiceProvider.php` in the `register()` method:
   ```php
   public function register()
   {
       // ... existing code ...

       $this->app->bind(App\Interfaces\Api\Admin\UserInterface::class, App\Repositories\Api\Admin\UserRepository::class);
   }
   ```

### Using in Controllers
Inject the interface for loose coupling:

```php
<?php

namespace App\Http\Controllers;

use App\Interfaces\Api\Admin\UserInterface;

class UserController extends Controller
{
    protected $userRepo;

    public function __construct(UserInterface $userRepo)
    {
        $this->userRepo = $userRepo;
    }

    public function index()
    {
        return $this->userRepo->all();
    }

    public function store(Request $request)
    {
        return $this->userRepo->create($request->validated());
    }

    // ... other methods
}
```

## Customization
- **Stubs**: Override stubs by publishing them (future feature) or editing `src/Stubs/` in your fork.
- **Model Path**: Assumes flat models (e.g., `App\Models\User`). For nested models, update the stub's import.
- **Bindings**: Uses `AppServiceProvider` for simplicity. For production, consider a dedicated `RepositoryServiceProvider`.

## Testing
```bash
composer test
```
(Tests use PHPUnit; add your own for custom stubs.)

## Changelog
Please see [CHANGELOG](CHANGELOG.md) for more information on what has changed recently.

## Contributing
Thank you for considering contributing! Please follow these steps:

1. Fork the repo on GitHub.
2. Create a feature branch (`git checkout -b feature/new-feature`).
3. Commit changes (`git commit -am 'Add new feature'`).
4. Push to the branch (`git push origin feature/new-feature`).
5. Open a Pull Request.

### Security Vulnerabilities
If you discover a security vulnerability, please email shishirjeishanul@gmail.com instead of opening an issue.

## License
The MIT License (MIT). Please see [License File](LICENSE) for more information.

## Credits
- [Jeishanul Haque Shishir](https://github.com/jeishanul)
- Built with ❤️ for the Laravel community.

---

⭐ **Star this repo if it helps your project!** Follow [@jeishanul on GitHub](https://github.com/jeishanul) for more packages.