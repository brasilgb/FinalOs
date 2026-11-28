<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\Order;
use Illuminate\Http\Request;
use Inertia\Inertia;

class LabelPrintingController extends Controller
{
    public function index() {
        $labels = Order::orderBy('id', 'DESC')->first() ?? ['id' => 0];
        return Inertia::render('label-printing/index', ['labels' => $labels]);
    }

    
    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'initialorder' => 'required|integer|min:1',
            'finalorder' => 'required|integer|gte:initialorder',
        ], [], ['initialorder' => 'ordem inicial', 'finalorder' => 'ordem final']);

        $initial = (int) $validated['initialorder'];
        $final = min((int) $validated['finalorder'], $initial + 96 * 20 - 1); // limite de 20 folhas por impressão

        $company = Company::first();
        $data = [];
        for ($i = $initial; $i <= $final; $i++) {
            $data[] = [
                'order' => $i,
                'telephone' => $company?->telephone,
                'company' => $company?->shortname,
            ];
        }
        return Inertia::render('label-printing/print-labels', ['data' => $data]);
    }
}
