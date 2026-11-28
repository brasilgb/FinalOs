<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Message;
use App\Models\Order;
use App\Models\Schedule;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class DashboardController extends Controller
{
    public function index()
    {
        $startDate = Carbon::now()->subDays(7)->startOfDay();
        $endDate = Carbon::now()->subDays(4)->endOfDay();

        $acount = [
            'numuser' => User::count(),
            'numcust' => Customer::count(),
            'numorde' => Order::count(),
            'numshed' => Schedule::count(),
            'nummess' => Message::count(),
        ];
        $orders = [
            'agendados' => Schedule::where('status', 1)->get('id'),
            'gerados'    => Order::where('service_status', 3)->get('id'),
            'aprovados'  => Order::where('service_status', 4)->get('id'),
            'concluidosca' => Order::where('service_status', 6)->get('id'),
            'concluidoscn' => Order::where('service_status', 7)->get('id'),

            'trintadias' => Order::where('service_status', 8)
                ->whereBetween('delivery_date', [$startDate, $endDate])
                ->with('customer')
                ->get()
        ];
        $chartequipments = Order::select(
            DB::raw('DATE(created_at) as date'),
            DB::raw('SUM(CASE WHEN equipment_id = 1 THEN 1 ELSE 0 END) as mobile_count'),
            DB::raw('SUM(CASE WHEN equipment_id = 2 THEN 1 ELSE 0 END) as desktop_count'),
            DB::raw('SUM(CASE WHEN equipment_id = 3 THEN 1 ELSE 0 END) as notebook_count')
        )
            ->where('created_at', '>=', Carbon::now()->subDays(90)->startOfDay())
            ->groupBy('date')
            ->orderBy('date', 'desc')
            ->get();
        return Inertia::render('dashboard/index', ['orders' => $orders, 'acount' => $acount, 'chartequipments' => $chartequipments]);
    }
}
