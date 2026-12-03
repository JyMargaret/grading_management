<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;

class AuditLog extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'action',
        'details',
        'ip',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public static function record(string $action, string $details = ''): void
    {
        static::create([
            'user_id' => Auth::id(),
            'action'  => substr($action, 0, 50),
            'details' => substr($details, 0, 255),
            'ip'      => substr((string)request()?->ip(), 0, 45),
        ]);
    }
}
