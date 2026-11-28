<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Company;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;

class CompanyController extends Controller
{
    
    public function getEmpresaInfo()
    {
        $empresa = Company::first();
        return response()->json([
            "success" => true,
            "data" => $empresa
        ]);
    }

    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $company = Company::orderBy('id', 'DESC')->first() ?? Company::create([]);

        return Inertia::render('company/index', ["company" => $company]);
    }

    /**
     * Display the specified resource.
     */
    public function update(Request $request, Company $company): RedirectResponse
    {
        $request->validate([
            'logo' => $request->hasFile('logo') ? 'image|mimes:jpeg,png,jpg,gif,svg,webp|max:5000' : 'nullable',
            'email' => 'nullable|email',
        ]);

        $data = $request->except('logo');
        $storePath = public_path('storage/logos');
        if ($request->hasFile('logo')) {
            $fileName = time() . '.' . $request->logo->extension();
            $request->logo->move($storePath, $fileName);
            if ($company->logo && file_exists($storePath . DIRECTORY_SEPARATOR . $company->logo)) {
                unlink($storePath . DIRECTORY_SEPARATOR . $company->logo);
            }
            $data['logo'] = $fileName;
        }
        $company->update($data);
        return redirect()->route('company.index')->with('success', 'Dados da empresa alterados com sucesso!');
    }
}
