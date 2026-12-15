<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['key', 'value'])]
class Setting extends Model
{
    /**
     * Default values for every store setting.
     *
     * @var array<string, string>
     */
    public const DEFAULTS = [
        'store_name' => 'My Store',
        'store_address' => '',
        'store_phone' => '',
        'currency' => '৳',
        'tax_rate' => '0',
        'receipt_footer' => 'Thank you for shopping with us!',
        'theme' => 'navy',
        'store_logo' => '',
    ];

    /**
     * Colour themes staff can pick from.
     *
     * @var list<string>
     */
    public const THEMES = ['navy', 'forest', 'ocean', 'espresso', 'ruby', 'daylight'];

    /** @var array<string, string>|null */
    protected static ?array $cache = null;

    /**
     * All settings merged over their defaults.
     *
     * @return array<string, string>
     */
    public static function store(): array
    {
        if (static::$cache === null) {
            /** @var array<string, string> $saved */
            $saved = static::query()->pluck('value', 'key')
                ->map(fn ($value) => (string) $value)
                ->all();

            $all = array_merge(self::DEFAULTS, $saved);
            $all['logo_url'] = $all['store_logo'] !== '' ? '/storage/'.ltrim($all['store_logo'], '/') : '';

            if (! in_array($all['theme'], self::THEMES, true)) {
                $all['theme'] = self::DEFAULTS['theme'];
            }

            static::$cache = $all;
        }

        return static::$cache;
    }

    public static function get(string $key): string
    {
        return static::store()[$key] ?? '';
    }

    /**
     * @param  array<string, string|null>  $values
     */
    public static function put(array $values): void
    {
        foreach ($values as $key => $value) {
            static::query()->updateOrCreate(['key' => $key], ['value' => $value ?? '']);
        }

        static::$cache = null;
    }

    public static function flush(): void
    {
        static::$cache = null;
    }
}
