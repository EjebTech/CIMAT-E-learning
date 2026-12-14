<?php

namespace App\Models\Concerns;

use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

trait Searchable
{
    /**
     * Accents français retirés des colonnes pour SQLite ; MySQL les ignore déjà par sa collation.
     * La liste reste courte : SQLite limite le nombre de fonctions imbriquées.
     */
    private const ACCENTS = [
        'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e', 'à' => 'a', 'â' => 'a', 'î' => 'i', 'ï' => 'i',
        'ô' => 'o', 'û' => 'u', 'ù' => 'u', 'ç' => 'c', 'É' => 'e', 'È' => 'e', 'À' => 'a',
    ];

    public static function normaliserRecherche(string $value): string
    {
        return Str::lower(Str::ascii($value));
    }

    /**
     * Chaque mot saisi doit se retrouver dans une des colonnes, sans tenir compte de la casse ni des accents.
     *
     * @param  Builder<static>  $query
     * @param  array<int, string>  $columns
     * @param  array<string, array<int, string>>  $relations
     * @param  (Closure(Builder<static>, string): void)|null  $orMatches  Conditions « ou » propres à la liste.
     */
    public function scopeRecherche(Builder $query, string $term, array $columns, array $relations = [], ?Closure $orMatches = null): void
    {
        foreach (preg_split('/\s+/u', $term, -1, PREG_SPLIT_NO_EMPTY) as $word) {
            $word = self::normaliserRecherche($word);
            $pattern = '%'.strtr($word, ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
            $whereColumnsLike = function (Builder $query, array $columns) use ($pattern): void {
                foreach ($columns as $column) {
                    $query->orWhereRaw(self::colonneNormalisee($query, $column)." LIKE ? ESCAPE '!'", [$pattern]);
                }
            };

            $query->where(function (Builder $query) use ($columns, $relations, $orMatches, $word, $whereColumnsLike): void {
                $whereColumnsLike($query, $columns);

                foreach ($relations as $relation => $relationColumns) {
                    $query->orWhereHas($relation, fn (Builder $related) => $related->where(
                        fn (Builder $group) => $whereColumnsLike($group, $relationColumns)
                    ));
                }

                if ($orMatches !== null) {
                    $orMatches($query, $word);
                }
            });
        }
    }

    private static function colonneNormalisee(Builder $query, string $column): string
    {
        $expression = $query->getQuery()->getGrammar()->wrap($query->qualifyColumn($column));

        // L'apostrophe typographique se cherche avec l'apostrophe du clavier.
        $expression = "REPLACE({$expression}, '’', '''')";

        foreach (self::ACCENTS as $accented => $plain) {
            $expression = "REPLACE({$expression}, '{$accented}', '{$plain}')";
        }

        return "LOWER({$expression})";
    }
}
