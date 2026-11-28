<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Checklist;
use App\Models\Company;
use App\Models\Order;
use App\Models\Receipt;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;

class ReceiptController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $receipt = Receipt::orderBy('id', 'DESC')->first() ?? Receipt::create([]);

        return Inertia::render('receipts/index', ["receipt" => $receipt]);
    }



    public function update(Request $request, Receipt $receipt): RedirectResponse
    {
        $data = $request->all();
        $receipt->update($data);
        return redirect()->route('receipts.index')->with('success', 'Recibos editados com sucesso');
    }

    public function printing($or, $tp)
    {
        $order = Order::with(['customer', 'equipment'])->findOrFail($or);
        $company = Company::first();
        $receipt = Receipt::first();
        $checklist = Checklist::where('equipment_id', $order->equipment_id)->first('checklist');

        return Inertia::render('receipts/print-receipt', ['order' => $order, 'type' => $tp, 'company' => $company, 'receipt' => $receipt, 'checklist' => $checklist]);
    }
}
