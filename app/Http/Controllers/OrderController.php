<?php

namespace App\Http\Controllers;

use App\Http\Requests\OrderRequest;
use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Equipment;
use App\Models\Order;
use App\Models\User;
use App\Models\WhatsappMessage;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;

class OrderController extends Controller
{
    // Display and linting order for id
    public function allOrder()
    {
        $dashData = [
            'numorder' => Order::count(),
            'numabertas' => Order::where('service_status', 1)->count(), // aberta
            'numgerados' => Order::where('service_status', 3)->count(), // orc. gerado
            'numaprovados' => Order::where('service_status', 4)->count(), // orc. aprovado
            'numconcluidosca' => Order::where('service_status', 6)->count(), // concluido cli nao avisado
            'numconcluidoscn' => Order::where('service_status', 7)->count(), // concluido cli avisado
        ];
        return [
            'success' => true,
            'result' => $dashData
        ];
    }

    // Display and linting order for id
    public function getOrder($order)
    {
        $query = Order::where('id', $order)->with(['customer', 'equipment'])->get();
        return [
            'success' => true,
            'result' => $query
        ];
    }

    // Display and listing customers for id order
    public function getOrderCli($customer)
    {
        $query = Order::where('customer_id', $customer)->with('customer')->with('equipment')->get();
        return [
            'success' => true,
            'result' => $query
        ];
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $status = (int) $request->get('status');
        $search = trim((string) $request->get('q'));
        $customer = $request->get('cl');

        $startDate = Carbon::now()->subDays(7)->startOfDay();
        $endDate = Carbon::now()->subDays(4)->endOfDay();

        $allfeedback = Order::where('service_status', 8)
            ->whereBetween('delivery_date', [$startDate, $endDate])
            ->get('id');

        $query = Order::orderBy('id', 'DESC');
        if ($status) {
            if ($status > 10) {
                // 999 = ordens entregues aguardando feedback
                $query->where('service_status', 8)
                    ->whereBetween('delivery_date', [$startDate, $endDate]);
            } else {
                $query->where('service_status', $status);
            }
        }
        if ($customer && ctype_digit((string) $customer)) {
            $query->where('customer_id', (int) $customer);
        }
        if ($search !== '') {
            // aceita "#123" ou "123" como número da ordem
            $orderNumber = ltrim($search, '#');
            $like = '%' . $search . '%';

            $query->where(function ($query) use ($search, $orderNumber, $like) {
                if (ctype_digit($orderNumber)) {
                    $query->orWhere('id', (int) $orderNumber);
                }
                $query->orWhere('model', 'like', $like)
                    ->orWhere('defect', 'like', $like)
                    ->orWhereHas('equipment', fn ($q) => $q->where('equipment', 'like', $like))
                    ->orWhereHas('customer', fn ($q) => $q->search($search));
            });
        }
        $orders = $query->with('equipment')->with('customer')->paginate(11)->withQueryString();
        $whats = WhatsappMessage::first();
        $trintadias = $allfeedback;

        return Inertia::render('orders/index', [
            'orders' => $orders,
            'whats' => $whats,
            'trintadias' => $trintadias,
            'filteredCustomer' => $customer && ctype_digit((string) $customer)
                ? Customer::find((int) $customer, ['id', 'name', 'cpf'])
                : null,
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $equipments = Equipment::get();
        $customers = Customer::get();
        return Inertia::render('orders/create-order', ['customers' => $customers, 'equipments' => $equipments]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(OrderRequest $request): RedirectResponse
    {
        $data = $request->all();
        $data['service_status'] = $data['service_status'] ?? 1;
        Order::create($data);
        return redirect()->route('orders.index')->with('success',  'Ordem cadastrada com sucesso');
    }

    /**
     * Display the specified resource.
     */
    public function show(Order $order)
    {
        $equipments = Equipment::get();
        $customers = Customer::get();
        $technicals = User::whereIn('roles', [1, 3])->where('is_active', 1)->get();
        return Inertia::render('orders/edit-order', ['order' => $order, 'customers' => $customers, 'technicals' => $technicals, 'equipments' => $equipments]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Order $order)
    {
        return redirect()->route('orders.show', ['order' => $order->id]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(OrderRequest $request, Order $order): RedirectResponse
    {
        $data = $request->except('delivery_date');

        // Registra a data de entrega somente quando a ordem passa para "Entregue" (8)
        $newStatus = (int) ($data['service_status'] ?? $order->service_status);
        if ($newStatus === 8 && (int) $order->service_status !== 8) {
            $data['delivery_date'] = now();
        } elseif ($newStatus !== 8) {
            $data['delivery_date'] = null;
        }

        $order->update($data);
        return redirect()->route('orders.show', ['order' => $order->id])->with('success', 'Ordem atualizada com sucesso');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Order $order)
    {
        $order->delete();
        return redirect()->route('orders.index')->with('success', 'Ordem excluída com sucesso');
    }

    public function getFeedback(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'orderid' => 'required|exists:orders,id',
            'feedback' => 'required|boolean',
        ]);
        Order::where('id', $validated['orderid'])->update(['feedback' => $validated['feedback']]);

        return redirect()->back()->with('success', 'Feedback atualizado com sucesso');
    }
}
