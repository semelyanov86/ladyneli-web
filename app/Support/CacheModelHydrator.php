<?php

declare(strict_types=1);

namespace App\Support;

use BackedEnum;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

/**
 * Safely serializes/deserializes Eloquent models as plain scalar arrays
 * so caches work with Laravel 13's `cache.serializable_classes = false`.
 */
final class CacheModelHydrator
{
    /**
     * @param  list<string>  $relations
     * @return array{attributes: array<string, scalar|null>, relations: array<string, array<string, scalar|null>|null>}
     */
    public static function dehydrate(Model $model, array $relations = []): array
    {
        $dehydratedRelations = [];

        foreach ($relations as $relation) {
            if (! $model->relationLoaded($relation)) {
                $dehydratedRelations[$relation] = null;

                continue;
            }

            $related = $model->getRelation($relation);

            $dehydratedRelations[$relation] = $related instanceof Model
                ? self::normalizeAttributes($related->getAttributes())
                : null;
        }

        return [
            'attributes' => self::normalizeAttributes($model->getAttributes()),
            'relations' => $dehydratedRelations,
        ];
    }

    /**
     * @template TModel of Model
     *
     * @param  class-string<TModel>  $modelClass
     * @param  array<mixed, mixed>  $payload
     * @param  array<string, class-string<Model>>  $relationClasses
     * @return TModel
     */
    public static function hydrate(string $modelClass, array $payload, array $relationClasses = []): Model
    {
        $attributes = self::stringKeyedArray($payload['attributes'] ?? null);
        $instance = (new $modelClass)->newFromBuilder($attributes);

        $relations = self::stringKeyedArray($payload['relations'] ?? null);

        foreach ($relationClasses as $relationName => $relatedClass) {
            $relatedAttributes = $relations[$relationName] ?? null;

            if (is_array($relatedAttributes)) {
                $relatedModel = (new $relatedClass)->newFromBuilder(self::stringKeyedArray($relatedAttributes));
                $instance->setRelation($relationName, $relatedModel);
            } else {
                $instance->setRelation($relationName, null);
            }
        }

        return $instance;
    }

    /**
     * @template TModel of Model
     *
     * @param  Collection<int, TModel>  $collection
     * @param  list<string>  $relations
     * @return list<array{attributes: array<string, scalar|null>, relations: array<string, array<string, scalar|null>|null>}>
     */
    public static function dehydrateCollection(Collection $collection, array $relations = []): array
    {
        $rows = [];

        foreach ($collection as $model) {
            $rows[] = self::dehydrate($model, $relations);
        }

        return $rows;
    }

    /**
     * @template TModel of Model
     *
     * @param  class-string<TModel>  $modelClass
     * @param  array<mixed, mixed>  $rows
     * @param  array<string, class-string<Model>>  $relationClasses
     * @return Collection<int, TModel>
     */
    public static function hydrateCollection(string $modelClass, array $rows, array $relationClasses = []): Collection
    {
        $models = [];

        foreach ($rows as $row) {
            if (is_array($row)) {
                $models[] = self::hydrate($modelClass, $row, $relationClasses);
            }
        }

        return new Collection($models);
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @return array<string, scalar|null>
     */
    private static function normalizeAttributes(array $attributes): array
    {
        $normalized = [];

        foreach ($attributes as $key => $value) {
            if ($value === null || is_scalar($value)) {
                $normalized[$key] = $value;
            } elseif ($value instanceof BackedEnum) {
                $normalized[$key] = $value->value;
            } elseif ($value instanceof DateTimeInterface) {
                $normalized[$key] = $value->format('Y-m-d H:i:s');
            } elseif (is_array($value)) {
                $encoded = json_encode($value);
                $normalized[$key] = is_string($encoded) ? $encoded : null;
            }
        }

        return $normalized;
    }

    /**
     * @return array<string, mixed>
     */
    private static function stringKeyedArray(mixed $value): array
    {
        if (! is_array($value)) {
            return [];
        }

        $result = [];

        foreach ($value as $key => $item) {
            if (is_string($key)) {
                $result[$key] = $item;
            }
        }

        return $result;
    }
}
