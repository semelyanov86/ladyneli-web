<?php

declare(strict_types=1);

namespace Database\Seeders\Concerns;

use RuntimeException;

trait LoadsSeedData
{
    /**
     * Load a JSON array object (single record) from database/seeders/data/.
     *
     * @return array<string, mixed>
     */
    protected function loadSeedObject(string $filename): array
    {
        $decoded = $this->decodeSeedFile($filename);

        if (! is_array($decoded) || array_is_list($decoded)) {
            throw new RuntimeException(sprintf('Seed file "%s" must decode to a JSON object.', $filename));
        }

        /** @var array<string, mixed> $decoded */
        return $decoded;
    }

    /**
     * Load a JSON list of associative arrays from database/seeders/data/.
     *
     * @return list<array<string, mixed>>
     */
    protected function loadSeedList(string $filename): array
    {
        $decoded = $this->decodeSeedFile($filename);

        if (! is_array($decoded) || ! array_is_list($decoded)) {
            throw new RuntimeException(sprintf('Seed file "%s" must decode to a JSON list.', $filename));
        }

        $items = [];

        foreach ($decoded as $index => $item) {
            if (! is_array($item)) {
                throw new RuntimeException(sprintf('Item #%d in seed file "%s" must be a JSON object.', $index, $filename));
            }

            /** @var array<string, mixed> $item */
            $items[] = $item;
        }

        return $items;
    }

    private function decodeSeedFile(string $filename): mixed
    {
        $path = database_path('seeders/data/'.$filename);

        if (! is_file($path)) {
            throw new RuntimeException(sprintf('Seed data file not found: %s', $path));
        }

        $contents = file_get_contents($path);

        if ($contents === false) {
            throw new RuntimeException(sprintf('Failed to read seed data file: %s', $path));
        }

        return json_decode($contents, true, 512, JSON_THROW_ON_ERROR);
    }
}
