<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = ['pegawai_id', 'uses_default_password', 'name', 'email', 'password', 'employee_id', 'department', 'position', 'employee_category_id', 'avatar', 'profile_photo_verified_at', 'office_id', 'shift_id', 'is_admin', 'account_status', 'employment_reviewed_by', 'employment_reviewed_at', 'employment_review_notes', 'privacy_consent_at', 'biometric_consent_at', 'two_factor_enabled'];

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
            'is_admin' => 'boolean',
            'uses_default_password' => 'boolean',
            'profile_photo_verified_at' => 'datetime',
            'employment_reviewed_at' => 'datetime',
            'privacy_consent_at' => 'datetime',
            'biometric_consent_at' => 'datetime',
            'two_factor_enabled' => 'boolean',
        ];
    }

    public function pegawai()
    {
        return $this->belongsTo(Pegawai::class);
    }

    public function getAccountStatusLabelAttribute(): string
    {
        return match ($this->account_status) {
            'active' => 'Aktif',
            'inactive' => 'Nonaktif',
            'pending' => 'Menunggu persetujuan',
            'rejected' => 'Ditolak',
            'needs_correction' => 'Perlu koreksi',
            default => 'Status belum diketahui',
        };
    }

    public function office()
    {
        return $this->belongsTo(Office::class);
    }

    public function shift()
    {
        return $this->belongsTo(Shift::class);
    }

    public function employeeCategory()
    {
        return $this->belongsTo(EmployeeCategory::class);
    }

    public function attendances()
    {
        return $this->hasMany(Attendance::class);
    }

    public function facePhotoRequests()
    {
        return $this->hasMany(FacePhotoRequest::class);
    }

    public function pendingFacePhotoRequest()
    {
        return $this->hasOne(FacePhotoRequest::class)->where('status', 'pending')->latestOfMany();
    }

    public function leaveRequests()
    {
        return $this->hasMany(LeaveRequest::class);
    }

    public function lkhReports()
    {
        return $this->hasMany(LkhReport::class);
    }

    public function employeeDocuments()
    {
        return $this->hasMany(EmployeeDocument::class);
    }

    public function sentMessages()
    {
        return $this->hasMany(Message::class, 'sender_id');
    }

    public function receivedMessages()
    {
        return $this->hasMany(Message::class, 'recipient_id');
    }

    public function employmentReviewer()
    {
        return $this->belongsTo(User::class, 'employment_reviewed_by');
    }

    public function payrollProfile()
    {
        return $this->hasOne(PayrollProfile::class);
    }

    public function payrollItems()
    {
        return $this->hasMany(PayrollItem::class);
    }
}
