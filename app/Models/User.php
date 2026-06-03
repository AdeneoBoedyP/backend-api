<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, HasRoles, HasUuids, Notifiable;

    protected $table = 'users';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $fillable = [
        'email',
        'password',
        'display_name',
        'phone',
        'phone_verified',
        'address',
        'latitude',
        'longitude',
        'default_address_id',
        'photo_url',
        'ktp_photo',
        'role',
        'merchant_type',
        'owner_verification_status',
        'owner_verification_submitted_at',
        'owner_verification_verified_at',
        'owner_verification_verified_by',
        'owner_verification_rejection_reason',
    ];

    protected $hidden = [
        'password',
    ];

    protected $casts = [
        'password' => 'hashed',
        'phone_verified' => 'boolean',
        'owner_verification_submitted_at' => 'datetime',
        'owner_verification_verified_at' => 'datetime',
    ];
}
