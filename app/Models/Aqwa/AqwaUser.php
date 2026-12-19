<?php

namespace App\Models\Aqwa;

use Carbon\Carbon;
use Illuminate\Auth\Passwords\CanResetPassword;
use Illuminate\Contracts\Auth\CanResetPassword as CanResetPasswordContract;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Notifications\Notifiable;

/**
 * Member / pelanggan AQWA Gym.
 * Tabel: aq_users (dipakai bersama oleh project aqwa-stagging).
 */
class AqwaUser extends Model implements CanResetPasswordContract
{
    use CanResetPassword, Notifiable;
    protected $table = 'aq_users';

    protected $fillable = [
        'name',
        'email',
        'phone',
        'password',
        'gender',
        'member_code',
        'birth_date',
        'weight_kg',
        'height_cm',
        'address',
        'emergency_name',
        'emergency_relation',
        'emergency_phone',
        'health_conditions',
        'health_notes',
        'on_medication',
        'activity_level',
        'goals',
        'goals_notes',
        'preferred_times',
        'avatar',
        'signature_path',
        'signature_url',
        'signature_signed_at',
        'member_photo_path',
        'member_photo_url',
        'member_photo_at',
        'documents_completed_at',
        'is_admin',
        'is_demo',
        'email_verified_at',
        'phone_verified_at',
        'profile_completed_at',
        'password_set_at',
        'created_by_admin',
        'invite_sent_at',
    ];

    protected $hidden = ['password', 'remember_token', 'otp_code'];

    /**
     * Normalisasi nomor HP ke format 08xxx setiap kali disimpan.
     */
    protected static function booted(): void
    {
        static::saving(function (self $user) {
            if ($user->isDirty('phone')) {
                $user->phone = \App\Support\PhoneNumber::normalizeOrKeep($user->phone);
            }

            if ($user->isDirty('emergency_phone')) {
                $user->emergency_phone = \App\Support\PhoneNumber::normalizeOrKeep($user->emergency_phone);
            }
        });
    }

    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
            'email_verified_at' => 'datetime',
            'phone_verified_at' => 'datetime',
            'profile_completed_at' => 'datetime',
            'signature_signed_at' => 'datetime',
            'member_photo_at' => 'datetime',
            'documents_completed_at' => 'datetime',
            'password_set_at' => 'datetime',
            'invite_sent_at' => 'datetime',
            'health_conditions' => 'array',
            'goals' => 'array',
            'preferred_times' => 'array',
            'on_medication' => 'boolean',
            'is_admin' => 'boolean',
            'is_demo' => 'boolean',
            'weight_kg' => 'float',
            'height_cm' => 'float',
        ];
    }

    public function memberships(): HasMany
    {
        return $this->hasMany(AqwaMembership::class, 'user_id');
    }

    public function memberDocuments(): HasMany
    {
        return $this->hasMany(AqwaMemberDocument::class, 'user_id')->orderBy('sequence');
    }

    /**
     * Nomor member permanen. Kalau kolom aq_users.member_code kosong,
     * ambil dari membership pertama.
     */
    public function permanentMemberCode(): ?string
    {
        $code = trim((string) $this->member_code);

        if ($code !== '') {
            return $code;
        }

        return $this->memberships()->orderBy('id')->value('member_code');
    }

    public function hasSignature(): bool
    {
        return ! empty($this->signature_path) && $this->signature_signed_at !== null;
    }

    public function hasMemberPhoto(): bool
    {
        return ! empty($this->member_photo_path) || ! empty($this->member_photo_url);
    }

    /**
     * Foto member benar-benar bisa ditampilkan?
     *
     * Kolom bisa terisi tapi filenya tidak ada (mis. terhapus, atau path
     * menunjuk ke file lain). Dipakai supaya UI tidak menampilkan gambar rusak.
     */
    public function memberPhotoExists(): bool
    {
        if (! $this->hasMemberPhoto()) {
            return false;
        }

        return \App\Support\SharedImage::exists(
            $this->member_photo_path,
            $this->member_photo_url
        );
    }

    /**
     * Tanda tangan benar-benar bisa ditampilkan?
     */
    public function signatureExists(): bool
    {
        if (! $this->hasSignature()) {
            return false;
        }

        return \App\Support\SharedImage::exists(
            $this->signature_path,
            $this->signature_url
        );
    }

    /**
     * URL tanda tangan untuk ditampilkan di web.
     */
    public function signatureImageUrl(): ?string
    {
        return \App\Support\SharedImage::url(
            $this->signature_path,
            $this->signature_url,
            (string) config('aqwa.public_url')
        );
    }

    /**
     * URL foto member untuk ditampilkan di web.
     */
    public function memberPhotoUrl(): ?string
    {
        return \App\Support\SharedImage::url(
            $this->member_photo_path,
            $this->member_photo_url,
            (string) config('aqwa.public_url')
        );
    }

    public function hasCompleteDocuments(): bool
    {
        return $this->hasSignature() && $this->hasMemberPhoto();
    }

    /**
     * @return array<int, string>
     */
    public function missingDocuments(): array
    {
        $missing = [];

        if (! $this->hasSignature()) {
            $missing[] = 'Tanda tangan surat pernyataan';
        }

        if (! $this->hasMemberPhoto()) {
            $missing[] = 'Foto member';
        }

        return $missing;
    }

    /**
     * Hanya akun asli (bukan akun demo).
     *
     * Dipakai di rekap & laporan supaya data demo tidak mengotori angka.
     */
    public function scopeReal(Builder $query): Builder
    {
        return $query->where('is_demo', false);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(AqwaOrder::class, 'user_id');
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(AqwaAttendance::class, 'user_id');
    }

    public function ptPackages(): HasMany
    {
        return $this->hasMany(AqwaPtPackage::class, 'user_id');
    }

    /**
     * Akun yang dibuatkan admin dan password-nya belum di-set user.
     */
    public function getNeedsPasswordSetupAttribute(): bool
    {
        return $this->password_set_at === null;
    }

    public function activeMembership(): HasOne
    {
        return $this->hasOne(AqwaMembership::class, 'user_id')
            ->where('status', 'active')
            ->whereDate('starts_at', '<=', now('Asia/Jakarta')->toDateString())
            ->whereDate('ends_at', '>=', now('Asia/Jakarta')->toDateString())
            ->orderByDesc('ends_at');
    }

    public function latestMembership(): HasOne
    {
        return $this->hasOne(AqwaMembership::class, 'user_id')->latestOfMany();
    }

    public function getGenderLabelAttribute(): string
    {
        return match ($this->gender) {
            'ikhwan' => 'Laki-laki',
            'akhwat' => 'Perempuan',
            default => '—',
        };
    }

    public function getInitialsAttribute(): string
    {
        $parts = preg_split('/\s+/', trim((string) $this->name)) ?: [];

        $initials = '';
        foreach (array_slice($parts, 0, 2) as $part) {
            $initials .= mb_strtoupper(mb_substr($part, 0, 1));
        }

        return $initials !== '' ? $initials : '?';
    }

    /**
     * Jadwal ganjil/genap: ikhwan tanggal ganjil, akhwat tanggal genap.
     */
    public function allowedDayParity(): ?string
    {
        return match ($this->gender) {
            'ikhwan' => 'odd',
            'akhwat' => 'even',
            default => null,
        };
    }

    public function canAttendOn(Carbon $date): bool
    {
        $parity = $this->allowedDayParity();

        if ($parity === null) {
            return true;
        }

        return $parity === 'odd' ? $date->day % 2 === 1 : $date->day % 2 === 0;
    }
}
