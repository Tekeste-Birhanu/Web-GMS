<?php

namespace App\Support;

final class MarketingIcon
{
    public static function brandSvgUrl(string $slug): ?string
    {
        $map = config('marketing_icons.brand_simple_icon_map', []);
        if (! isset($map[$slug])) {
            return null;
        }

        $file = $map[$slug];
        $version = (string) config('marketing_icons.simple_icons_version', '13.16.0');

        return 'https://cdn.jsdelivr.net/npm/simple-icons@'.$version.'/icons/'.$file.'.svg';
    }

    /**
     * @return array<string, string> material slug => absolute SVG URL
     */
    public static function brandSvgUrlMap(): array
    {
        $map = config('marketing_icons.brand_simple_icon_map', []);
        $out = [];
        foreach (array_keys($map) as $slug) {
            $u = self::brandSvgUrl($slug);
            if ($u !== null) {
                $out[$slug] = $u;
            }
        }

        return $out;
    }
}
