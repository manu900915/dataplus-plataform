<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

class ApiToken extends Model
{
    protected $table = 'api_tokens';

    protected $fillable = [
        'user_id',
        'name',
        'token_hash',
        'last_used_at',
        'expires_at',
    ];

    protected $hidden = [
        'token_hash',
    ];

    protected $casts = [
        'last_used_at' => 'datetime',
        'expires_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }

    /**
     * Crea un token Bearer opaco (solo se devuelve el texto plano una vez; en BD se guarda SHA-256).
     *
     * @return array{plain_token: string, model: self}
     */
    public static function issueFor(User $user, string $deviceName = 'android-apk', ?int $expiryDays = null): array
    {
        $days = $expiryDays ?? (int) env('API_TOKEN_EXPIRY_DAYS', 30);
        $expiresAt = $days > 0 ? Carbon::now()->addDays($days) : null;

        $secret = bin2hex(random_bytes(32));
        $hash = hash('sha256', $secret);

        $model = static::create([
            'user_id' => $user->id,
            'name' => mb_substr(trim($deviceName) ?: 'android-apk', 0, 120),
            'token_hash' => $hash,
            'expires_at' => $expiresAt,
        ]);

        return [
            'plain_token' => $model->id . '|' . $secret,
            'model' => $model,
        ];
    }

    /**
     * Verifica y devuelve el registro ApiToken a partir de un Bearer token "{id}|{secret}".
     */
    public static function findValidToken(string $bearerToken): ?self
    {
        $parts = explode('|', $bearerToken, 2);
        if (count($parts) !== 2 || !ctype_digit($parts[0]) || $parts[1] === '') {
            return null;
        }

        $record = static::with('user')->find((int) $parts[0]);
        if (!$record || !$record->user) {
            return null;
        }

        $candidateHash = hash('sha256', $parts[1]);
        if (!hash_equals($record->token_hash, $candidateHash)) {
            return null;
        }

        if ($record->isExpired()) {
            $record->delete();
            return null;
        }

        return $record;
    }
}
