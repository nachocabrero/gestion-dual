<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

class StrSort
{
    /**
     * Mapa de sustitución de caracteres con tilde o signos diacríticos
     * por sus caracteres base equivalentes en minúsculas.
     */
    protected const CHAR_MAP = [
        'Á' => 'a', 'É' => 'e', 'Í' => 'i', 'Ó' => 'o', 'Ú' => 'u', 'Ü' => 'u',
        'á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u',
        'À' => 'a', 'È' => 'e', 'Ì' => 'i', 'Ò' => 'o', 'Ù' => 'u',
        'à' => 'a', 'è' => 'e', 'ì' => 'i', 'ò' => 'o', 'ù' => 'u',
        'Â' => 'a', 'Ê' => 'e', 'Î' => 'i', 'Ô' => 'o', 'Û' => 'u',
        'â' => 'a', 'ê' => 'e', 'î' => 'i', 'ô' => 'o', 'û' => 'u',
        'Ã' => 'a', 'Õ' => 'o', 'ã' => 'a', 'õ' => 'o',
        'Ä' => 'a', 'Ë' => 'e', 'Ï' => 'i', 'Ö' => 'o',
        'ä' => 'a', 'ë' => 'e', 'ï' => 'i', 'ö' => 'o',
    ];

    /**
     * Normaliza una cadena para ordenación alfabética:
     * sustituye vocales con tildes/diéresis por vocales base en minúsculas.
     */
    public static function normalize(?string $str): string
    {
        if ($str === null || $str === '') {
            return '';
        }

        $normalized = strtr($str, self::CHAR_MAP);

        return mb_strtolower($normalized, 'UTF-8');
    }

    /**
     * Compara dos cadenas de texto de forma insensible a tildes y mayúsculas/minúsculas.
     * Si las versiones normalizadas son idénticas, desempata con la comparación original.
     */
    public static function compare(?string $a, ?string $b): int
    {
        $normA = self::normalize($a);
        $normB = self::normalize($b);

        $cmp = strcmp($normA, $normB);
        if ($cmp !== 0) {
            return $cmp;
        }

        return strcmp($a ?? '', $b ?? '');
    }

    /**
     * Asegura que la función STR_SORT_KEY esté registrada en SQLite si aplica.
     */
    public static function ensureSqliteFunctions($connection = null): void
    {
        $conn = $connection ?? DB::connection();
        if ($conn->getDriverName() === 'sqlite') {
            try {
                $conn->getPdo()->sqliteCreateFunction('STR_SORT_KEY', function ($val) {
                    return self::normalize($val);
                });
            } catch (\Throwable $e) {
                // Ya registrada o no compatible
            }
        }
    }

    /**
     * Aplica ordenación alfabética insensible a tildes sobre una consulta Eloquent / Query Builder.
     * En SQLite (entorno de tests) utiliza la función STR_SORT_KEY registrada en PDO;
     * en MySQL aprovecha la colación utf8mb4_unicode_ci.
     */
    public static function applyOrderBy($query, string $column, string $direction = 'asc')
    {
        $direction = strtolower($direction) === 'desc' ? 'desc' : 'asc';

        if (DB::connection()->getDriverName() === 'sqlite') {
            self::ensureSqliteFunctions($query->getConnection());
            return $query->orderByRaw("STR_SORT_KEY({$column}) {$direction}");
        }

        return $query->orderBy($column, $direction);
    }

    /**
     * Aplica una condición LIKE insensible a tildes sobre una columna.
     * En SQLite utiliza la función STR_SORT_KEY registrada en PDO;
     * En MySQL u otros motores aprovecha la colación utf8mb4_unicode_ci
     * y genera variantes con y sin tilde si el término incluye diacríticos.
     */
    public static function whereLike($query, string $column, ?string $term, string $boolean = 'and')
    {
        if ($term === null || trim($term) === '') {
            return $query;
        }

        $term = trim($term);
        $driver = $query->getConnection()->getDriverName();

        if ($driver === 'sqlite') {
            self::ensureSqliteFunctions($query->getConnection());
            $method = strtolower($boolean) === 'or' ? 'orWhereRaw' : 'whereRaw';
            return $query->$method("STR_SORT_KEY({$column}) LIKE STR_SORT_KEY(?)", ["%{$term}%"]);
        }

        $termLower = mb_strtolower($term, 'UTF-8');
        $normalized = self::normalize($term);

        if ($normalized !== $termLower) {
            // El término incluye tildes o caracteres diacríticos específicos:
            // buscar tanto el término original como su versión normalizada sin tilde
            return $query->where(function ($sub) use ($column, $term, $normalized) {
                $sub->where($column, 'like', "%{$term}%")
                    ->orWhere($column, 'like', "%{$normalized}%");
            }, null, null, $boolean);
        }

        return $query->where($column, 'like', "%{$term}%", $boolean);
    }

    /**
     * Aplica una condición OR LIKE insensible a tildes sobre una columna.
     */
    public static function orWhereLike($query, string $column, ?string $term)
    {
        return self::whereLike($query, $column, $term, 'or');
    }

    /**
     * Aplica búsqueda insensible a tildes sobre una lista de columnas agrupadas con OR.
     */
    public static function applySearch($query, array $columns, ?string $term, string $boolean = 'and')
    {
        if ($term === null || trim($term) === '' || empty($columns)) {
            return $query;
        }

        $term = trim($term);

        return $query->where(function ($sub) use ($columns, $term) {
            foreach ($columns as $idx => $column) {
                $bool = $idx === 0 ? 'and' : 'or';
                self::whereLike($sub, $column, $term, $bool);
            }
        }, null, null, $boolean);
    }
}
