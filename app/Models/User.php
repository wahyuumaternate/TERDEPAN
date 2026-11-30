<?php

namespace App\Models;

use App\Notifications\ResetPasswordNotification;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use NotificationChannels\WebPush\HasPushSubscriptions;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, HasPushSubscriptions, HasRoles, Notifiable, SoftDeletes;

    protected $guarded = [];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'must_change_password' => 'boolean',
        ];
    }

    public function profile(): HasOne
    {
        return $this->hasOne(UserProfile::class);
    }

    /**
     * Ganti notifikasi reset password bawaan (bahasa Inggris) dengan versi Bahasa Indonesia —
     * lihat App\Notifications\ResetPasswordNotification.
     */
    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new ResetPasswordNotification($token));
    }

    /**
     * ASN (PNS, CPNS, PPPK) yang memiliki SKP, rating, dan predikat (PRD BR-9).
     */
    public function isAsn(): bool
    {
        return in_array($this->profile?->status_kepegawaian, UserProfile::STATUS_KEPEGAWAIAN_ASN, true);
    }

    /**
     * Pejabat penilai = atasan langsung (PRD BR-7), bukan pemberi tugas.
     */
    public function pejabatPenilai(): ?User
    {
        return $this->profile?->atasanLangsung;
    }

    /**
     * Bawahan langsung berstatus ASN yang masih dinilai setiap bulan.
     *
     * @return Builder<User>
     */
    public function bawahanAsnLangsung(): Builder
    {
        return static::query()->whereHas('profile', fn (Builder $profile) => $profile
            ->where('atasan_langsung_id', $this->id)
            ->whereIn('status_kepegawaian', UserProfile::STATUS_KEPEGAWAIAN_ASN)
            ->whereIn('status_aktif', UserProfile::STATUS_AKTIF_DINILAI));
    }

    /**
     * Get the penugasan (assignments) for the user.
     */
    public function penugasan()
    {
        return $this->hasMany(\Modules\Penugasan\Models\Penugasan::class, 'pegawai_id');
    }
}
