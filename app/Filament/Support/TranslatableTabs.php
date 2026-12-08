<?php

declare(strict_types=1);

namespace App\Filament\Support;

use App\Enums\Locale;
use Closure;
use Filament\Forms\Components\Field;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Illuminate\Database\Eloquent\Model;

final class TranslatableTabs
{
    public static function filledLocalesSummary(Model $record, string $attribute): string
    {
        $total = count(Locale::supported());
        $filled = self::filledLocalesCount($record, $attribute);

        return "{$filled}/{$total}";
    }

    public static function filledLocalesColor(Model $record, string $attribute): string
    {
        $total = count(Locale::supported());
        $filled = self::filledLocalesCount($record, $attribute);

        if ($filled >= $total) {
            return 'success';
        }

        return $filled > 0 ? 'warning' : 'gray';
    }

    public static function filledLocalesCount(Model $record, string $attribute): int
    {
        $raw = $record->getAttribute($attribute);

        if (! is_array($raw)) {
            return 0;
        }

        $filled = 0;

        foreach (Locale::supported() as $locale) {
            if (self::isFilledValue($raw[$locale->value] ?? null)) {
                $filled++;
            }
        }

        return $filled;
    }

    /**
     * Build 7-language tabs with automatic RTL input attributes for Hebrew/Arabic
     * and live translation completeness badges.
     *
     * @param  Closure(Locale): list<Component>  $schemaForLocale
     * @param  list<string>  $trackedAttributes  Top-level translatable JSON attributes used for the completeness badge (e.g. ['title', 'body'])
     */
    public static function make(string $label, Closure $schemaForLocale, array $trackedAttributes = []): Tabs
    {
        $tabs = [];

        foreach (Locale::supported() as $locale) {
            $components = $schemaForLocale($locale);

            if ($locale->isRtl()) {
                self::applyRtlAttributes($components);
            }

            $tabLabel = strtoupper($locale->value).($locale->isRtl() ? ' · RTL' : '');

            $tab = Tab::make($tabLabel)
                ->id('locale-tab-'.$locale->value)
                ->schema($components);

            if ($trackedAttributes !== []) {
                $tab
                    ->badge(static function (Get $get) use ($locale, $trackedAttributes): string {
                        $filled = self::countFilledAttributes($get, $locale, $trackedAttributes);
                        $total = count($trackedAttributes);

                        if ($filled === $total) {
                            return '✓';
                        }

                        return "{$filled}/{$total}";
                    })
                    ->badgeColor(static function (Get $get) use ($locale, $trackedAttributes): string {
                        $filled = self::countFilledAttributes($get, $locale, $trackedAttributes);
                        $total = count($trackedAttributes);

                        if ($filled === $total) {
                            return 'success';
                        }

                        return $filled > 0 ? 'warning' : 'gray';
                    })
                    ->badgeTooltip(
                        $locale->nativeLabel().($locale->isRtl() ? ' (RTL — справа налево)' : '')
                    );
            }

            $tabs[] = $tab;
        }

        return Tabs::make($label)
            ->tabs($tabs)
            ->contained(true)
            ->columnSpanFull();
    }

    /**
     * @param  list<Component>  $components
     */
    private static function applyRtlAttributes(array $components): void
    {
        foreach ($components as $component) {
            if (
                $component instanceof TextInput
                || $component instanceof Textarea
                || $component instanceof RichEditor
                || $component instanceof TagsInput
            ) {
                $component->extraInputAttributes([
                    'dir' => 'rtl',
                    'style' => 'text-align: right;',
                ], merge: true);
            }

            if ($component instanceof Repeater) {
                $simpleField = $component->getSimpleField();

                if ($simpleField instanceof Field) {
                    self::applyRtlAttributes([$simpleField]);
                }
            }

            $children = $component->getDefaultChildComponents();

            if (is_array($children) && $children !== []) {
                $childComponents = array_values(array_filter(
                    $children,
                    static fn (mixed $child): bool => $child instanceof Component,
                ));

                if ($childComponents !== []) {
                    self::applyRtlAttributes($childComponents);
                }
            }
        }
    }

    /**
     * @param  list<string>  $trackedAttributes
     */
    private static function countFilledAttributes(Get $get, Locale $locale, array $trackedAttributes): int
    {
        $filled = 0;

        foreach ($trackedAttributes as $attribute) {
            $value = $get("{$attribute}.{$locale->value}");

            if (self::isFilledValue($value)) {
                $filled++;
            }
        }

        return $filled;
    }

    private static function isFilledValue(mixed $value): bool
    {
        if (is_string($value)) {
            $plain = trim(strip_tags($value));

            return $plain !== '';
        }

        if (is_array($value)) {
            return $value !== [];
        }

        return false;
    }
}
