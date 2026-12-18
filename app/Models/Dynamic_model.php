<?php

namespace App\Models;

use Illuminate\Support\Facades\DB;

class Dynamic_model
{
    public function get_all($table, $where)
    {
        if (!empty($where)) {
            return DB::table($table)->where($where)->get();
        } else {
            return DB::table($table)->get();
        }   
    }

    public function get_one($table, $where)
    {
        return DB::table($table)->where($where)->first(); // returns stdClass
    }

    public function save_data($table, $data)
    {
        return DB::table($table)->insertGetId($data);
    }

    public function update_data($table, $data, $where)
    {
        // Make sure $where is not empty
        if (empty($where)) {
            return false;
        }

        return DB::table($table)
                 ->where($where)
                 ->update($data);
    }

    public function deleteRecord($table, $id)
    {
        return DB::table($table)
            ->where('id', $id)
            ->delete();
    }

    public function check_exist($table, $userId, $today)
    {
        return DB::table($table)
        ->where('user_id', $userId)
        ->when(!empty($today), function ($query) use ($today) {
            $query->whereDate('date', $today);
        })
        ->exists();
    }

    public function check_email_exist($table, $email)
    {
        return DB::table($table)
        ->where('email', $email)
        ->exists();
    }

    public function check_exist_word($table, $field, $value, $excludeId = null)
    {
        return DB::table($table)
            ->where($field, $value)
            ->when(!empty($excludeId), function ($query) use ($excludeId) {
                $query->where('id', '!=', $excludeId);
            })
            ->where('created_by', Auth::user()->id)
            ->exists();
    }

    public function execute_query($query)
    {
        return $query->get();
    }

    /**
     * Save or get Google user
     * Returns user record
     */
    public function get_or_create_google_user($table, $googleUser)
    {
        return DB::transaction(function () use ($table, $googleUser) {

            // Check if user exists
            $user = DB::table($table)
                ->where('email', $googleUser->getEmail())
                ->first();

            if (!$user) {
                // Insert new user
                $userId = DB::table($table)->insertGetId([
                    'name'         => $googleUser->getName(),
                    'email'        => $googleUser->getEmail(),
                    'password'     => bcrypt(rand(1000, 9999)),
                    'google_bind'  => 1,
                    'created_date' => now(),
                    'updated_date' => now(),
                ]);

                // Fetch the newly created user
                $user = DB::table($table)->where('user_id', $userId)->first();
            }

            return $user;
        });
    }

    public function getMonthlySales($userId, $year = null)
    {
        $year = $year ?? date('Y');

        $monthlySales = DB::table('salary_tbl')
            ->select(DB::raw('MONTH(date_wage) as month'), DB::raw('SUM(amount) as total_sales'))
            ->whereYear('date_wage', $year)
            ->where('user_id', $userId)
            ->where('amount', '>', 0)
            ->groupBy(DB::raw('MONTH(date_wage)'))
            ->orderBy('month')
            ->pluck('total_sales', 'month');

        // Fill missing months with 0
        $sales = [];
        for ($i = 1; $i <= 12; $i++) {
            $sales[] = $monthlySales->get($i, 0);
        }

        return $sales;
    }
}
