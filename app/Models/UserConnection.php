<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One user on one device (IP address + browser): when it was first and last seen. */
class UserConnection extends Model
{
    public $timestamps = false;

    protected $fillable = ['user_id', 'ip', 'user_agent', 'fingerprint', 'last_seen_at'];

    protected function casts(): array
    {
        return ['first_seen_at' => 'datetime', 'last_seen_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** "Chrome · Android": short and readable, from the browser's user agent. */
    public function device(): string
    {
        $agent = $this->user_agent;
        $first = fn (array $names) => collect($names)->first(fn ($name, $needle) => str_contains($agent, $needle));

        $browser = $first(['Edg' => 'Edge', 'OPR' => 'Opera', 'SamsungBrowser' => 'Samsung Internet', 'Firefox' => 'Firefox', 'FxiOS' => 'Firefox', 'CriOS' => 'Chrome', 'Chrome' => 'Chrome', 'Safari' => 'Safari']);
        $system = $first(['Android' => 'Android', 'iPhone' => 'iPhone', 'iPad' => 'iPad', 'Windows' => 'Windows', 'Mac OS' => 'Mac', 'Linux' => 'Linux']);

        return implode(' · ', array_filter([$browser, $system])) ?: '—';
    }
}
