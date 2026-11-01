<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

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
        ];
    }

    /**
     * Bootstrap the model and its events.
     * Design decision: Automatically provisions a zero-balance wallet for newly created sellers.
     */
    protected static function booted(): void
    {
        static::created(function (User $user) {
            if ($user->role === 'seller' && ! $user->wallet()->exists()) {
                $user->wallet()->create(['balance' => 0.00]);
            }
        });
    }

    /**
     * Determine if user has admin privileges.
     */
    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    /**
     * Determine if user is a seller.
     */
    public function isSeller(): bool
    {
        return $this->role === 'seller';
    }

    /**
     * Shipments owned by this seller.
     */
    public function shipments(): HasMany
    {
        return $this->hasMany(Shipment::class, 'seller_id');
    }

    /**
     * Wallet associated with this seller.
     */
    public function wallet(): HasOne
    {
        return $this->hasOne(Wallet::class, 'seller_id');
    }
}
