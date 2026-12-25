<?php

namespace App\Models;

use App\Enums\SchoolReportSource;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

class SchoolStudentReport extends Model
{
    protected $fillable = [
        'school_id',
        'total_students',
        'total_teachers',
        'total_staff',
        'report_year',
        'report_month',
        'reported_at',
        'source',
    ];

    protected function casts(): array
    {
        return [
            'total_students' => 'integer',
            'total_teachers' => 'integer',
            'total_staff' => 'integer',
            'report_year' => 'integer',
            'report_month' => 'integer',
            'reported_at' => 'datetime',
            'source' => SchoolReportSource::class,
        ];
    }

    /**
     * The month this report stands for, e.g. "October 2026".
     */
    public function getPeriodLabelAttribute(): string
    {
        return Carbon::create($this->report_year, $this->report_month)->format('F Y');
    }

    /**
     * The reported counts in one line, e.g. "450 student(s), 25 teacher(s), 8 staff" —
     * teachers and staff are left out when the school did not send them.
     */
    public function countsSummary(string $students = 'student(s)', string $teachers = 'teacher(s)', string $staff = 'staff'): string
    {
        return collect([
            "{$this->total_students} {$students}",
            $this->total_teachers === null ? null : "{$this->total_teachers} {$teachers}",
            $this->total_staff === null ? null : "{$this->total_staff} {$staff}",
        ])->filter()->implode(', ');
    }

    // Relationships
    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }
}
