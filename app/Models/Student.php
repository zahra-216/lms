<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class Student extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'registration_no',
        'name',
        'email',
        'branch',
        'password',
        'semester_id',
        'course_id',
        'level_id',
        'last_seen_at',
        'photo',
        'qr_token',
        'status',
        'status_reason',
        'access_until',
    ];

    protected $casts = [
        'access_until' => 'date',
    ];

    protected $hidden = [
        'password',
    ];

    // 🔥 OPTIONAL RELATIONSHIPS (RECOMMENDED)

    public function course()
    {
        return $this->belongsTo(Course::class);
    }

    public function level()
    {
        return $this->belongsTo(Level::class);
    }
    public function subjects()
    {
        return $this->belongsToMany(Subject::class);
    }
    public function marks()
    {
        return $this->hasMany(\App\Models\Mark::class);
    }
        public function certificates()
    {
        return $this->hasMany(\App\Models\Certificate::class);
    }
    public function getIntakeAttribute()
    {
        $parts = explode('/', $this->registration_no);
        return $parts[count($parts) - 2] ?? null;
    }
    public function semester()
    {
        return $this->belongsTo(Semester::class);
    }

    public function quizSubmissions()
    {
        return $this->hasMany(\App\Models\QuizSubmission::class);
    }

    public function chatMessages()
    {
        return $this->hasMany(ChatMessage::class);
    }

    public function ensureQrToken()
    {
        if (!$this->qr_token) {
            $this->update(['qr_token' => bin2hex(random_bytes(32))]);
        }
        return $this->qr_token;
    }


    /** Branch names saved with a long dash are shown with a short hyphen. */
    public function getBranchAttribute($value)
    {
        return $value === null ? null : str_replace(["\u{2013}", "\u{2014}"], '-', $value);
    }
}
