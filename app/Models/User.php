<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable, HasApiTokens;

    const ROLE_ADMIN = 'admin';
    const ROLE_GESTIONNAIRE = 'gestionnaire';
    const ROLE_CAISSIERE = 'caissiere';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'actif',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'actif' => 'boolean',
        ];
    }

    /**
     * Check if user has admin role
     */
    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    /**
     * Check if user has gestionnaire role
     */
    public function isGestionnaire(): bool
    {
        return $this->role === self::ROLE_GESTIONNAIRE;
    }

    /**
     * Check if user has caissiere role
     */
    public function isCaissiere(): bool
    {
        return $this->role === self::ROLE_CAISSIERE;
    }

    /**
     * Check if user has permission
     */
    public function hasPermission(string $permission): bool
    {
        $permissions = [
            self::ROLE_ADMIN => [
                'dashboard:read', 'dashboard:export',
                'clients:read', 'clients:create', 'clients:update', 'clients:delete',
                'marchandises:read', 'marchandises:create', 'marchandises:update', 'marchandises:delete',
                'camions:read', 'camions:create', 'camions:update', 'camions:delete',
                'factures:read', 'factures:create', 'factures:update', 'factures:delete',
                'paiements:read', 'paiements:create', 'paiements:update', 'paiements:delete',
                'dettes:read', 'dettes:manage',
                'parametres:read', 'parametres:update',
                'utilisateurs:read', 'utilisateurs:manage',
                'rapports:read', 'rapports:export'
            ],
            self::ROLE_GESTIONNAIRE => [
                'dashboard:read', 'dashboard:export',
                'clients:read', 'clients:create', 'clients:update',
                'marchandises:read', 'marchandises:create', 'marchandises:update', 'marchandises:delete',
                'camions:read', 'camions:create', 'camions:update', 'camions:delete',
                'factures:read', 'factures:create', 'factures:update',
                'paiements:read', 'paiements:create', 'paiements:update',
                'dettes:read', 'dettes:manage',
                'rapports:read', 'rapports:export'
            ],
            self::ROLE_CAISSIERE => [
                'dashboard:read',
                'clients:read',
                'marchandises:read',
                'factures:read', 'factures:create', 'factures:update',
                'paiements:read', 'paiements:create', 'paiements:update', 'paiements:delete',
                'rapports:basic'
            ]
        ];

        return in_array($permission, $permissions[$this->role] ?? []);
    }

    /**
     * Get the factures created by this user
     */
    public function factures(): HasMany
    {
        return $this->hasMany(Facture::class);
    }

    /**
     * Get the paiements recorded by this user
     */
    public function paiements(): HasMany
    {
        return $this->hasMany(Paiement::class);
    }
}
