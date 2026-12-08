<?php

declare(strict_types=1);

namespace App\Filament\Support;

use Filament\Forms\Components\FileUpload;
use Filament\Tables\Columns\ImageColumn;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

final class MediaUpload
{
    public static function field(string $name, string $directory): FileUpload
    {
        return FileUpload::make($name)
            ->disk('public')
            ->visibility('public')
            ->directory($directory)
            ->image()
            ->imageEditor()
            ->maxSize(5120)
            ->openable()
            ->getUploadedFileUsing(
                /**
                 * @param  array<string, string>|string|null  $storedFileNames
                 * @return array{name: string, size: int, type: string|null, url: string}|null
                 */
                static function (FileUpload $component, string $file, string|array|null $storedFileNames): ?array {
                    if (self::isStaticPublicAsset($file)) {
                        $fullPath = self::resolveStaticPublicPath($file);

                        if ($fullPath === null) {
                            return null;
                        }

                        $mime = mime_content_type($fullPath);
                        $size = filesize($fullPath);

                        return [
                            'name' => basename($file),
                            'size' => is_int($size) ? $size : 0,
                            'type' => is_string($mime) ? $mime : 'image/webp',
                            'url' => asset(ltrim($file, '/')),
                        ];
                    }

                    $normalizedNames = null;

                    if (is_string($storedFileNames)) {
                        $normalizedNames = $storedFileNames;
                    } elseif (is_array($storedFileNames)) {
                        $normalizedNames = [];

                        foreach ($storedFileNames as $key => $value) {
                            if (is_string($key) && is_string($value)) {
                                $normalizedNames[$key] = $value;
                            }
                        }
                    }

                    return $component->getUploadedFile($file, $normalizedNames);
                }
            )
            ->getOpenableFileUrlUsing(static function (FileUpload $component, string $file): string {
                if (self::isStaticPublicAsset($file)) {
                    return asset(ltrim($file, '/'));
                }

                return Storage::disk('public')->url($file);
            });
    }

    public static function column(string $name): ImageColumn
    {
        return ImageColumn::make($name)
            ->getStateUsing(static function (Model $record) use ($name): ?string {
                $raw = $record->getAttribute($name);

                return is_string($raw) ? self::url($raw) : null;
            });
    }

    public static function url(?string $path): ?string
    {
        if ($path === null || trim($path) === '') {
            return null;
        }

        $trimmed = trim($path);

        if (str_starts_with($trimmed, 'http://') || str_starts_with($trimmed, 'https://')) {
            return $trimmed;
        }

        if (str_starts_with($trimmed, '/')) {
            return asset(ltrim($trimmed, '/'));
        }

        return Storage::disk('public')->url($trimmed);
    }

    private static function isStaticPublicAsset(string $file): bool
    {
        return str_starts_with($file, '/images/');
    }

    private static function resolveStaticPublicPath(string $file): ?string
    {
        $relative = ltrim($file, '/');

        if (str_contains($relative, '..')) {
            return null;
        }

        $fullPath = public_path($relative);

        return is_file($fullPath) ? $fullPath : null;
    }
}
