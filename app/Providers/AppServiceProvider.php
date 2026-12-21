<?php

namespace App\Providers;

use App\Models\Administrateur;
use App\Models\Etudiant;
use App\Models\Professeur;
use App\Services\MoyenneEtudiant;
use Illuminate\Auth\Events\Login;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Event;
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
        Relation::morphMap([
            'administrateur' => Administrateur::class,
            'professeur' => Professeur::class,
            'etudiant' => Etudiant::class,
        ]);

        Event::listen(Login::class, function (Login $event): void {
            if (in_array($event->guard, ['admin', 'prof', 'etudiant'], true)) {
                $event->user->forceFill(['DerniereConnexion' => now()])->saveQuietly();
            }
        });

        Blade::directive('moyenne', fn (string $expression): string => '<?php echo e(\\'.MoyenneEtudiant::class."::formater({$expression})); ?>");
    }
}
