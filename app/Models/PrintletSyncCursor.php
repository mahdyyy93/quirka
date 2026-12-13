<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PrintletSyncCursor extends Model
{
    protected $primaryKey = 'stream';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = ['stream', 'cursor'];

    public static function get(string $stream): ?string
    {
        return static::find($stream)?->cursor;
    }

    public static function put(string $stream, ?string $cursor): void
    {
        static::updateOrCreate(['stream' => $stream], ['cursor' => $cursor]);
    }
}
