<?php
namespace App\Http\Controllers;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use App\Models\Salary;
use App\Models\SalaryTotalDateDay;
use App\Http\Requests\StoreSalaryRequest;
use App\Http\Requests\UpdateSalaryRequest;
use App\Helpers\SalaryHelper;
use Carbon\Carbon;

class Salary_Maintenance extends Controller
{
    public function index()
    {
        return view('salary_maintenance.page', [
            'user' => Auth::user(),
            'page' => (object)[
                'page_title' => 'Salary Input',
                'page_description' => ''
            ]
        ]);
    }

    public function add()
    {
        return view('salary_maintenance.add', [
            'user' => Auth::user(),
            'page' => (object)[
                'page_title' => 'Sales Input',
                'page_description' => ''
            ]
        ]);
    }

    public function id($id = null)
    {
        $user = Auth::user();

        if (!$user) {
            abort(403, 'Unauthorized access.');
        }

        $page = (object)[
            'page_title' => 'Salary Input',
            'page_description' => ''
        ];

        try {
            $decryptedId = Crypt::decryptString($id);
        } catch (\Exception $e) {
            abort(404, 'Invalid or tampered record ID.');
        }

        $salaryTotal = SalaryTotalDateDay::where('id', $decryptedId)
            ->where('user_id', $user->id)
            ->first();

        if (!$salaryTotal) {
            abort(404, 'Record not found.');
        }

        return view('salary_maintenance.add', [
            'get_data' => [$salaryTotal],
            'user' => $user,
            'page' => $page
        ]);
    }


    public function get_list_page(Request $request)
    {
        $userId = Auth::user()->id;

        $data = Salary::select(
            'date_wage as date',
            DB::raw('SUM(amount) as total_sales')
        )
            ->where('user_id', $userId)
            ->groupBy('date_wage')
            ->orderBy('date_wage', 'asc')
            ->get()
            ->map(function ($item) use ($userId) {
                $salaryTotal = SalaryTotalDateDay::where('date', $item->date)
                    ->where('user_id', $userId)
                    ->first();

                return [
                    'date' => $item->date,
                    'total_sales' => $item->total_sales,
                    'id' => $salaryTotal?->id,
                    'encrypted_id' => $salaryTotal ? Crypt::encryptString($salaryTotal->id) : null,
                    'total_netsales' => $item->total_sales * 0.8,
                ];
            });

        return response()->json($data);
    }

    public function get_list(Request $request)
    {
        try {
            $request->validate([
                'date' => 'required|date_format:Y-m-d',
            ]);

            $salaries = Salary::where('date_wage', $request->input('date'))
                ->where('user_id', Auth::user()->id)
                ->get();

            return response()->json($salaries);
        } catch (\Illuminate\Validation\ValidationException $e) {
            \Log::error('get_list validation error: ' . json_encode($e->errors()));
            return response()->json(['error' => $e->errors()], 422);
        } catch (\Exception $e) {
            \Log::error('get_list error: ' . $e->getMessage());
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function fetchSales()
    {
        try {
            $salaries = Salary::where('user_id', Auth::user()->id)
                ->where('amount', '>', 0)
                ->select(
                    DB::raw("YEAR(date_wage) as year"),
                    DB::raw("MONTH(date_wage) as month"),
                    DB::raw("DATE_FORMAT(date_wage, '%M') as month_name"),
                    DB::raw('SUM(amount) as total_sales'),
                    DB::raw('ROUND(SUM(amount * 0.8), 2) as net_sales_after_8'),
                    DB::raw('ROUND((SUM(amount * 0.8) * 0.02), 2) as commission_2_percent')
                )
                ->groupBy(
                    DB::raw("YEAR(date_wage)"),
                    DB::raw("MONTH(date_wage)"),
                    DB::raw("DATE_FORMAT(date_wage, '%M')")
                )
                ->orderBy(DB::raw("YEAR(date_wage)"), 'desc')
                ->orderBy(DB::raw("MONTH(date_wage)"), 'desc')
                ->get()
                ->map(function ($item) {
                    // Ensure numeric values are properly cast
                    return [
                        'year' => (int)$item->year,
                        'month' => (int)$item->month,
                        'month_name' => $item->month_name,
                        'total_sales' => floatval($item->total_sales) ?? 0,
                        'net_sales_after_8' => floatval($item->net_sales_after_8) ?? 0,
                        'commission_2_percent' => floatval($item->commission_2_percent) ?? 0,
                    ];
                });

            return response()->json($salaries);
        } catch (\Exception $e) {
            \Log::error('fetchSales error: ' . $e->getMessage());
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function monthDetails($month, $year)
    {
        try {
            // Handle month as numeric or string
            $monthNumber = is_numeric($month) ? (int)$month : date('m', strtotime($month));
            $monthName = date('F', mktime(0, 0, 0, $monthNumber, 1));
            $userId = Auth::user()->id;

            $data = Salary::select(
                'date_wage as date',
                DB::raw('SUM(amount) as total_sales')
            )
                ->whereMonth('date_wage', $monthNumber)
                ->whereYear('date_wage', $year)
                ->where('user_id', $userId)
                ->groupBy('date_wage')
                ->orderBy('date_wage', 'asc')
                ->get()
                ->map(function ($item) use ($userId) {
                    $salaryTotal = SalaryTotalDateDay::where('date', $item->date)
                        ->where('user_id', $userId)
                        ->first();

                    $totalSales = floatval($item->total_sales) ?? 0;
                    $netSales = $totalSales * 0.8; // 20% deduction
                    $commission = $netSales * 0.02; // 2% commission

                    return [
                        'id' => $salaryTotal?->id,
                        'encrypted_id' => $salaryTotal ? Crypt::encryptString($salaryTotal->id) : null,
                        'date' => $item->date,
                        'total_sales' => $totalSales,
                        'net_sales_after_8' => round($netSales, 2),
                        'commission_2_percent' => round($commission, 2),
                    ];
                });

            return response()->json($data);
        } catch (\Exception $e) {
            \Log::error('monthDetails error: ' . $e->getMessage());
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function insertData(StoreSalaryRequest $request)
    {
        try {
            $user = Auth::user();

            // Create salary record with validated data
            $salary = Salary::create([
                'user_id' => $user->id,
                'date_wage' => $request->validated('date_wage'),
                'amount' => $request->validated('amount'),
            ]);

            // Check if daily total exists, create if not
            $salaryTotal = SalaryTotalDateDay::firstOrCreate(
                [
                    'user_id' => $user->id,
                    'date' => $request->validated('date_wage'),
                ],
                [
                    'total' => 0,
                    'created_date' => now(),
                ]
            );

            // Log the activity
            SalaryHelper::logActivity($user->id, 'salary_created', [
                'salary_id' => $salary->id,
                'total' => $salary->amount,
                'date' => $salary->date_wage,
            ]);

            return response()->json([
                'status' => 'success',
                'message' => 'Salary record created successfully',
                'encrypted_id' => Crypt::encryptString($salaryTotal->id),
                'data' => $salary
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            \Log::error('insertData validation error: ' . json_encode($e->errors()));
            return response()->json([
                'status' => 'failed',
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            \Log::error('insertData error: ' . $e->getMessage());
            return response()->json([
                'status' => 'failed',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    public function save_date_total_sale(Request $request)
    {
        $request->validate([
            'total' => 'required|numeric|min:0|max:999999.99',
            'id' => 'required|string',
        ]);

        try {
            $id = Crypt::decryptString($request->input('id'));
        } catch (\Exception $e) {
            return response()->json(['status' => 'failed', 'message' => 'Invalid record ID'], 400);
        }

        $salaryTotal = SalaryTotalDateDay::where('id', $id)
            ->where('user_id', Auth::user()->id)
            ->first();

        if (!$salaryTotal) {
            return response()->json(['status' => 'failed', 'message' => 'Record not found'], 404);
        }

        $salaryTotal->update(['total' => $request->input('total')]);

        SalaryHelper::logActivity(Auth::user()->id, 'salary_total_updated', [
            'salary_total_id' => $salaryTotal->id,
            'total' => $salaryTotal->total,
        ]);

        return response()->json(['status' => 'success', 'message' => 'Total amount updated successfully']);
    }

    public function update(UpdateSalaryRequest $request, $id)
    {
        $salary = Salary::where('id', $id)
            ->where('user_id', Auth::user()->id)
            ->firstOrFail();

        // Check authorization using policy
        $this->authorize('update', $salary);

        $salary->update($request->validated());

        SalaryHelper::logActivity(Auth::user()->id, 'salary_updated', [
            'salary_id' => $salary->id,
            'amount' => $salary->amount,
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Salary record updated successfully',
            'data' => $salary
        ]);
    }

    public function destroy($id)
    {
        $salary = Salary::where('id', $id)
            ->where('user_id', Auth::user()->id)
            ->firstOrFail();

        // Check authorization using policy
        $this->authorize('delete', $salary);

        $amount = $salary->amount;
        $salary->delete();

        SalaryHelper::logActivity(Auth::user()->id, 'salary_deleted', [
            'salary_id' => $id,
            'amount' => $amount,
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Record deleted successfully'
        ]);
    }

    public function checkDate(Request $request)
    {
        $request->validate([
            'date' => 'required|date_format:Y-m-d',
        ]);

        $record = SalaryTotalDateDay::where('date', $request->query('date'))
            ->where('user_id', Auth::user()->id)
            ->first();

        if ($record) {
            return response()->json([
                'exists' => true,
                'record' => [
                    'id' => $record->id,
                    'user_id' => $record->user_id,
                    'date' => $record->date,
                    'total' => $record->total,
                    'created_date' => $record->created_date,
                    'encrypted_id' => Crypt::encryptString($record->id),
                    'amount' => $record->total,
                ]
            ]);
        }

        return response()->json(['exists' => false]);
    }

}
