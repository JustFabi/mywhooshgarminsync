<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Setting extends Model {
    protected $primaryKey = 'key';
    public $incrementing = false;
    protected $keyType = 'string';
    protected $fillable = ['key', 'value'];
    public static function getValue(string $key, ?string $default = null): ?string {
        try { $v = static::query()->where('key', $key)->value('value'); }
        catch (\Throwable) { return $default; }
        return $v === null ? $default : (string) $v;
    }
    public static function putValue(string $key, ?string $value): void {
        static::query()->updateOrCreate(['key' => $key], ['value' => $value]);
    }
}
