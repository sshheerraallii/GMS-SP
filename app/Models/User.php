<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, HasRoles;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    /**
     * V10-P1: everyone who may be credited with booking a shift — Super Admin
     * plus anyone holding shifts.assign (today: Admin, Accountant, Moderator).
     * Resolved once per request; the user table is small.
     *
     * @return \Illuminate\Support\Collection<int,self>
     */
    public static function shiftBookers(): \Illuminate\Support\Collection
    {
        static $cached = null;

        if ($cached === null) {
            $cached = static::query()
                ->orderBy('name')
                ->get(['id', 'name'])
                ->filter(fn (self $u) => $u->can('shifts.assign'))
                ->values();
        }

        return $cached;
    }

    /** Is this id someone who may be credited with a booking? */
    public static function isShiftBooker($id): bool
    {
        return $id !== null && static::shiftBookers()->contains('id', (int) $id);
    }

    protected $fillable = [
        'ui_theme',
        'name',
        'email',
        'contact_email',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
    ];
}
