<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BannedWord extends Model
{
    use HasFactory;

    protected $table = 'banned_word_tbl';
    public $timestamps = false;
    protected $fillable = ['created_by', 'word', 'description', 'created_date', 'updated_date'];

    /**
     * Get the user that created the banned word.
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by', 'id');
    }

    /**
     * Scope to filter by creator.
     */
    public function scopeByCreator($query, $userId)
    {
        return $query->where('created_by', $userId);
    }

    /**
     * Check if a word is banned.
     */
    public static function isWordBanned($word): bool
    {
        return self::where('word', strtolower($word))->exists();
    }

    /**
     * Get all banned words for display.
     */
    public static function getAllBannedWords()
    {
        return self::pluck('word')->toArray();
    }
}
