<?php

namespace App\Http\Controllers;

use App\Models\Schedule;
use App\Http\Controllers\Controller;
use App\Http\Requests\ScheduleRequest;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;

class ScheduleController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $search = trim((string) $request->get('q'));
        $sdate = $request->get('dt');
        $status = $request->get('st');
        $clid = $request->get('cl');

        $query = Schedule::orderBy('id', 'DESC');

        if ($sdate) {
            $query->whereDate('schedules', $sdate);
        }
        if ($status) {
            $query->where('status', $status);
        }
        if ($clid && ctype_digit((string) $clid)) {
            $query->where('customer_id', (int) $clid);
        }
        if ($search !== '') {
            $like = '%' . $search . '%';
            $query->where(function ($query) use ($search, $like) {
                if (ctype_digit($search)) {
                    $query->orWhere('id', (int) $search);
                }
                $query->orWhere('service', 'like', $like)
                    ->orWhereHas('customer', fn ($q) => $q->search($search))
                    ->orWhereHas('user', fn ($q) => $q->where('name', 'like', $like));
            });
        }
        $schedules = $query->with(['user', 'customer'])->paginate(12)->withQueryString();
        
        return Inertia::render('schedules/index', [
            'schedules' => $schedules,
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $customers = Customer::get();
        $technicals = User::whereIn('roles', [1, 3])->where('is_active', 1)->get();
        return Inertia::render('schedules/create-schedule', ['customers' => $customers, 'technicals' => $technicals]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(ScheduleRequest $request): RedirectResponse
    {
        $data = $request->all();
        Schedule::create($data);
        return redirect()->route('schedules.index')->with('success', 'Agenda cadastrada com sucesso');
    }

    /**
     * Display the specified resource.
     */
    public function show(Schedule $schedule)
    {
        $customers = Customer::get();
        $technicals = User::whereIn('roles', [1, 3])->where('is_active', 1)->get();
        return Inertia::render('schedules/edit-schedule', ['schedule' => $schedule, 'customers' => $customers, 'technicals' => $technicals]);
    }
 
    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Schedule $schedule)
    {
        return redirect()->route('schedules.show', ['schedule' => $schedule->id]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(ScheduleRequest $request, Schedule $schedule): RedirectResponse
    {
        $data = $request->all();
        $schedule->update($data);
        return redirect()->route('schedules.show', ['schedule' => $schedule->id])->with('success', 'Agenda editada com sucesso');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Schedule $schedule)
    {
        $schedule->delete();
        return redirect()->route('schedules.index')->with('success', 'Agenda excluida com sucesso');
    }
}
