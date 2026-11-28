<?php

namespace App\Http\Controllers;

use App\Models\Budget;
use App\Http\Controllers\Controller;
use App\Http\Requests\BudgetsRequest;
use App\Models\Brand;
use App\Models\EQModel;
use App\Models\Service;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;

class BudgetController extends Controller
{

    public function getOrcamentos(Request $request)
    {
        $query = Budget::with(['service', 'brand', 'eqmodel'])
            ->where('service_id', $request->servico);

        if ($request->brand || $request->eqmodel) {
            $query->where('brand_id', $request->brand)->where('eqmodel_id', $request->eqmodel);
        }

        $orcamento = $query->first();

        if (!$orcamento) {
            return response()->json([
                'status' => false,
                'message' => 'Nenhum orçamento encontrado para os dados informados',
                'data' => null,
            ], 404);
        }

        return response()->json([
            'status' => true,
            'data' => [
                "id" => $orcamento->id,
                "servico" => $orcamento->service?->service,
                "marca" => $orcamento->brand?->brand,
                "modelo" => $orcamento->eqmodel?->model,
                "descricao" => $orcamento->description,
                "valor" => $orcamento->value,
                "created_at" => $orcamento->created_at,
            ],
        ], 200);
    }
    
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $search = $request->get('q');
        $query = Budget::with('brand')->with('eqmodel')->with('service')->orderBy('id', 'DESC');
        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('description', 'like', '%' . $search . '%')
                    ->orWhereHas('service', fn ($s) => $s->where('service', 'like', '%' . $search . '%'));
            });
        }
        $budgets = $query->paginate(12)->withQueryString();
        $brands = Brand::get();
        $models = EQModel::get();
        $services = Service::get();
        return Inertia::render('budgets/index', ['budgets' => $budgets, 'brands' => $brands, 'models' => $models, 'services' => $services]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(BudgetsRequest $request): RedirectResponse
    {
        $data = $request->all();
        Budget::create($data);
        return redirect()->route('register-budgets.index')->with('success', 'Orçamento cadastrado com sucesso');
    }

    /**
     * Display the specified resource.
     */
    public function show(Budget $budget)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Budget $budget)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(BudgetsRequest $request, Budget $budget): RedirectResponse
    {
        $data = $request->all();
        $budget->update($data);
        return redirect()->route('register-budgets.index')->with('success', 'Orçamento editado com sucesso');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Budget $budget)
    {
        $budget->delete();
        return redirect()->route('register-budgets.index')->with('success', 'Orçamento excluido com sucesso!');
    }
}
