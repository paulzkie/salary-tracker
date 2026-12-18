<?php
namespace App\Http\Controllers;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use App\Models\Dynamic_model;
use Carbon\Carbon;

class Home extends Controller
{
    protected Dynamic_model $model;

    public function __construct(Dynamic_model $model)
    {
        $this->middleware(['auth', 'nocache']);
        $this->model = $model;
    }

    private function buildDashboardData($user): array
    {
        $userData = DB::table('user_tbl')->where('id', $user->id)->first();
        // Get basic totals
        $sales = $this->model->getMonthlySales($user->id);
        $totalUser = DB::table('user_tbl')->count();
        $totalSales = DB::table('salary_tbl')
            ->where('user_id', $user->id)
            ->sum('amount');

        // Current month
        $startOfMonth = Carbon::now()->startOfMonth();
        $endOfMonth   = Carbon::now()->endOfMonth();

        $monthlySalesTotal = DB::table('salary_tbl')
            ->where('user_id', $user->id)
            ->whereBetween('date_wage', [$startOfMonth, $endOfMonth])
            ->sum('amount');

        // Current week
        $startOfWeek = Carbon::now()->startOfWeek();
        $endOfWeek   = Carbon::now()->endOfWeek();

        $weeklySales = DB::table('salary_tbl')
            ->where('user_id', $user->id)
            ->whereBetween('date_wage', [$startOfWeek, $endOfWeek])
            ->sum('amount');

        // 💱 Convert USD to PHP
        $response = Http::get('https://open.er-api.com/v6/latest/USD');
        $usdToPhp = $response->json('rates.PHP') ?? 57; // fallback rate

        // Convert each month’s sales (from your Dynamic_model)
        $salesInPHP = [];
        foreach ($sales as $usdAmount) {
            $salesInPHP[] = round($usdAmount * $usdToPhp, 2);
        }

        $weeklySalesPHP = round($weeklySales * $usdToPhp, 2);
        $monthlySalesTotalPHP = round($monthlySalesTotal * $usdToPhp, 2);
        $totalSalesPHP = round($totalSales * $usdToPhp, 2);

        //Commission
        $getTotalCommission = DB::table('salary_tbl')
            ->select(
                DB::raw("YEAR(MIN(date_wage)) as year"),
                DB::raw("DATE_FORMAT(MIN(date_wage), '%M') as month"),
                DB::raw("SUM(amount) as total_sales"),
                DB::raw("ROUND(SUM(amount * 0.8), 2) as net_sales_after_8"),
                DB::raw("ROUND(SUM(amount * 0.8 * 0.02), 2) as commission_2_percent")
            )
            ->where('user_id', Auth::user()->id)
            ->whereNotNull('amount')
            ->where('amount', '>', 0)
            ->groupBy(DB::raw("YEAR(date_wage), MONTH(date_wage)"))
            ->orderBy(DB::raw("YEAR(date_wage)"), 'desc')
            ->orderBy(DB::raw("MONTH(date_wage)"), 'desc')
            ->get();

        $getMonthlyCommission = DB::table('salary_tbl')
            ->where('user_id', Auth::user()->id)
            ->whereMonth('date_wage', now()->month)
            ->whereYear('date_wage', now()->year)
            ->whereNotNull('amount')
            ->where('amount', '>', 0)
            ->sum(DB::raw('ROUND(amount * 0.8 * 0.02, 2)'));

        $totalCommission = $getMonthlyCommission ?? 0;
        $commissionPHP = round($totalCommission * $usdToPhp, 2);

        return [
            'user' => $userData,
            'salesData' => $sales,
            'salesDataPhp' => $salesInPHP,
            'totalUser' => $totalUser,
            'totalSales' => (object) ['usd' => $totalSales, 'php' => $totalSalesPHP],
            'weeklySales' => (object) ['usd' => $weeklySales, 'php' => $weeklySalesPHP],
            'monthlySales' => (object) ['usd' => $monthlySalesTotal, 'php' => $monthlySalesTotalPHP],
            'totalCommission' => (object) ['usd' => $totalCommission, 'php' => $commissionPHP],
        ];
    }

    public function index()
    {
        $user = Auth::user();
        $page = (object)[
            'page_title' => 'Dashboard',
            'page_description' => ''
        ];

        $data = $this->buildDashboardData($user);

        return view('page', array_merge($data, [
            'page' => $page,
        ]));
    }

    public function dashboardData()
    {
        $user = Auth::user();
        $data = $this->buildDashboardData($user);

        return response()->json($data);
    }
}
