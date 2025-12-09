<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Carbon\Carbon;

class OtpToken extends Model
{
    protected $fillable = [
        'user_id',
        'token',
        'type',
        'identifier',
        'expires_at',
        'used',
        'attempts',
        'metadata'
    ];

    protected $casts = [
        'expires_at' => 'datetime',
        'used' => 'boolean',
        'attempts' => 'integer',
        'metadata' => 'array'
    ];

    protected $hidden = [
        'token'
    ];

    /**
     * Relation avec l'utilisateur
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Vérifie si le token est expiré
     */
    public function isExpired(): bool
    {
        return $this->expires_at->isPast();
    }

    /**
     * Vérifie si le token est valide (non utilisé et non expiré)
     */
    public function isValid(): bool
    {
        return !$this->used && !$this->isExpired() && $this->attempts < 3;
    }

    /**
     * Incrémente le compteur de tentatives
     */
    public function incrementAttempts(): void
    {
        $this->increment('attempts');
    }

    /**
     * Marque le token comme utilisé
     */
    public function markAsUsed(): void
    {
        $this->update([
            'used' => true,
            'attempts' => $this->attempts + 1
        ]);
    }

    /**
     * Génère un nouveau token OTP sécurisé
     */
    public static function generateSecureToken(): string
    {
        return str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    }

    /**
     * Crée un nouveau token OTP pour un utilisateur
     */
    public static function createForUser(
        int $userId,
        string $type = 'login',
        ?string $identifier = null,
        int $expiresInMinutes = 10
    ): self {
        // Invalide les tokens précédents du même type pour cet utilisateur
        self::where('user_id', $userId)
            ->where('type', $type)
            ->where('used', false)
            ->update(['used' => true]);

        return self::create([
            'user_id' => $userId,
            'token' => self::generateSecureToken(),
            'type' => $type,
            'identifier' => $identifier,
            'expires_at' => Carbon::now()->addMinutes($expiresInMinutes),
            'metadata' => [
                'ip_address' => request()->ip(),
                'user_agent' => request()->userAgent(),
                'created_at' => Carbon::now()->toISOString()
            ]
        ]);
    }

    /**
     * Trouve un token valide par valeur et utilisateur
     */
    public static function findValidToken(string $token, int $userId, string $type = 'login'): ?self
    {
        return self::where('token', $token)
            ->where('user_id', $userId)
            ->where('type', $type)
            ->where('used', false)
            ->where('expires_at', '>', Carbon::now())
            ->where('attempts', '<', 3)
            ->first();
    }

    /**
     * Nettoie les tokens expirés (job à exécuter régulièrement)
     */
    public static function cleanupExpiredTokens(): int
    {
        return self::where('expires_at', '<', Carbon::now())
            ->orWhere('used', true)
            ->orWhere('attempts', '>=', 3)
            ->delete();
    }

    /**
     * Scope pour les tokens valides
     */
    public function scopeValid($query)
    {
        return $query->where('used', false)
            ->where('expires_at', '>', Carbon::now())
            ->where('attempts', '<', 3);
    }

    /**
     * Scope pour les tokens expirés
     */
    public function scopeExpired($query)
    {
        return $query->where('expires_at', '<=', Carbon::now());
    }
}
