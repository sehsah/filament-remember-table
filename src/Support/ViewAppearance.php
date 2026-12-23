<?php

namespace Sehsah\FilamentRememberTable\Support;

use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Str;

class ViewAppearance
{
    public const COLORS = ['gray', 'primary', 'success', 'info', 'warning', 'danger'];

    /** @return array<string, string> */
    public static function icons(): array
    {
        $icons = [];

        foreach (Heroicon::cases() as $icon) {
            // Offer outline icons, keeping one searchable entry per Heroicon.
            if (str_starts_with($icon->name, 'Outlined')) {
                continue;
            }

            $icons['heroicon-o-'.$icon->value] = Str::headline($icon->value);
        }

        return $icons;
    }

    /** @return array<string, string> */
    public static function searchIcons(string $search): array
    {
        $matches = array_slice(array_filter(
            static::icons(),
            static fn (string $label, string $icon): bool => str_contains(mb_strtolower($label.' '.$icon), mb_strtolower(trim($search))),
            ARRAY_FILTER_USE_BOTH,
        ), 0, 30, true);

        foreach ($matches as $icon => $label) {
            $matches[$icon] = static::iconLabel($icon);
        }

        return $matches;
    }

    public static function iconLabel(?string $icon): ?string
    {
        $label = static::icons()[$icon] ?? null;

        if ($label === null) {
            return $icon === null ? null : e($icon);
        }

        return svg($icon, attributes: ['style' => 'width:1.25rem;height:1.25rem;display:inline-block;vertical-align:middle;margin-inline-end:0.5rem'])->toHtml().e($label);
    }
}
