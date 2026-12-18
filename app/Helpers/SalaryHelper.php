<?php

namespace App\Helpers;

use Illuminate\Support\Facades\Log;

class SalaryHelper
{
    /**
     * Format amount as currency
     */
    public static function formatCurrency($amount): string
    {
        return '$' . number_format($amount, 2);
    }

    /**
     * Calculate total salary for a date range
     */
    public static function calculateTotalSalary($salaries): float
    {
        return $salaries->sum('amount');
    }

    /**
     * Get average salary
     */
    public static function getAverageSalary($salaries): float
    {
        return $salaries->count() > 0 ? $salaries->avg('amount') : 0;
    }

    /**
     * Log activity
     */
    public static function logActivity($userId, $action, $details = []): void
    {
        Log::info("User {$userId} performed action: {$action}", $details);
    }

    /**
     * Check if word is banned (case-insensitive)
     */
    public static function containsBannedWords($text, $bannedWords): bool
    {
        $text = strtolower($text);
        foreach ($bannedWords as $word) {
            if (stripos($text, strtolower($word)) !== false) {
                return true;
            }
        }
        return false;
    }
}
