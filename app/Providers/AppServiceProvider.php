<?php

namespace App\Providers;

use App\Services\MoyenneEtudiant;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Blade::directive('moyenne', fn (string $expression): string => '<?php echo e(\\'.MoyenneEtudiant::class."::formater({$expression})); ?>");
    }
}
