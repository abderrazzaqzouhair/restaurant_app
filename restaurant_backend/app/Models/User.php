<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
 
use Tymon\JWTAuth\Contracts\JWTSubject; // <- important

class User extends Authenticatable implements JWTSubject
{
    use Notifiable;

    // Champs remplissables
    protected $fillable = [
        'email',
        'password',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'verification_expires_at' => 'datetime',
        'reset_expires_at' => 'datetime',
    ];

    // Relation avec le profil
    public function profile()
    {
        return $this->hasOne(Profile::class);
    }

    // ===== Méthodes JWT =====
    public function getJWTIdentifier()
    {
        return $this->getKey(); // retourne l'ID de l'utilisateur
    }

    public function getJWTCustomClaims()
    {
        return []; // pas de claims supplémentaires
    }
}
