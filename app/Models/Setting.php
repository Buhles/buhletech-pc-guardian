<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'key',
        'value',
    ];

    /**
     * Read a setting, falling back to the default in config/guardian.php.
     */
    public static function read(string $key): string
    {
        return static::query()->where('key', $key)->value('value')
            ?? (string) config("guardian.defaults.{$key}");
    }

    public static function write(string $key, string|int $value): void
    {
        static::query()->updateOrCreate(['key' => $key], ['value' => (string) $value]);
    }
}
