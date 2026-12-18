<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SalaryTotalDateDay extends Model
{
    use HasFactory;

    protected $table = 'salary_total_date_day_tbl';
    public $timestamps = false;
    protected $fillable = ['user_id', 'date', 'total', 'created_date'];
    protected $casts = [
        'date' => 'date',
        'total' => 'decimal:2',
    ];

    /**
     * Get the user that owns the salary total record.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }

    /**
     * Scope to filter by user.
     */
    public function scopeByUser($query, $userId)
    {
        return $query->where('user_id', $userId);
    }

    /**
     * Scope to filter by date range.
     */
    public function scopeByDateRange($query, $startDate, $endDate)
    {
        return $query->whereBetween('date', [$startDate, $endDate]);
    }
}
