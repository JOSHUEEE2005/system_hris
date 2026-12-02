<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LeaveRequestSubmission extends Model
{
    protected $fillable = [
        'user_id',
        'profile_type',
        'employee_number',
        'employee_name',
        'designation',
        'department',
        'employment_status',
        'leave_type',
        'pay_type',
        'date_filed',
        'start_date',
        'end_date',
        'number_of_days',
        'return_date',
        'reason',
        'urgent_contact_mobile',
        'urgent_contact_email',
        'signature_name',
        'signature_confirmed',
        'status',
        'review_remarks',
        'reviewed_at',
    ];

    protected $casts = [
        'date_filed' => 'date',
        'start_date' => 'date',
        'end_date' => 'date',
        'return_date' => 'date',
        'number_of_days' => 'decimal:2',
        'signature_confirmed' => 'boolean',
        'reviewed_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
