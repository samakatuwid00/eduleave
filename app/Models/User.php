<?php

namespace App\Models;

use App\Notifications\QueuedResetPassword;
use App\Notifications\QueuedVerifyEmail;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable implements MustVerifyEmail
{
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'phone',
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
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'email_bounced_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function employeeProfile(): HasOne
    {
        return $this->hasOne(EmployeeProfile::class, 'user_id');
    }

    public function sendEmailVerificationNotification(): void
    {
        // A hard bounce means the address does not exist. Re-sending only
        // produces another NDR against our sending reputation, so stop here
        // and let the UI tell the user to contact an administrator.
        if ($this->email_bounced_at !== null) {
            return;
        }

        $this->notify(new QueuedVerifyEmail);
    }

    public function hasBouncedEmail(): bool
    {
        return $this->email_bounced_at !== null;
    }

    public function verificationEmailCooldownKey(): string
    {
        return 'verification-email:user:'.$this->getAuthIdentifier();
    }

    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new QueuedResetPassword($token));
    }

    public function dashboardRouteName(): string
    {
        if ($this->usertype === 'admin') {
            return 'admin.dashboard';
        }

        return $this->status === 'pending'
            ? '/user/dashboard/warning'
            : 'user/dashboard';
    }

    public function isAdmin()
    {
        return $this->admin;  // Assumes 'is_admin' field exists
    }

    public function Pending()
    {
        return $this->pending;  // Assumes 'is_admin' field exists
    }
}
