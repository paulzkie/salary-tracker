<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Salary extends Model
{
    use HasFactory;

    protected $table = 'salary_tbl';
    public $timestamps = false;
    protected $fillable = ['user_id', 'date_wage', 'amount'];
    protected $casts = [
        'date_wage' => 'date',
        'amount' => 'decimal:2',
    ];

    /**
     * Get the user that owns the salary record.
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
        return $query->whereBetween('date_wage', [$startDate, $endDate]);
    }
}
