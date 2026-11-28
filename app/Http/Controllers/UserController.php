<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Requests\UserRequest;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;

class UserController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $search = $request->get('q');
        $query = User::orderBy('id', 'DESC');
        if ($search) {
            $query->where('name', 'like', '%' . $search . '%');
        }
        $users = $query->paginate(12);
        return Inertia::render('users/index', ['users' => $users]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return Inertia::render('users/create-user');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(UserRequest $request): RedirectResponse
    {
        $data = $request->except(['is_root', 'password_confirmation']);
        $data['password'] = Hash::make($request->password);
        User::create($data);
        return redirect()->route('users.index')->with('success', 'Usuário cadastrado com sucesso');
    }

    /**
     * Display the specified resource.
     */
    public function show(User $user)
    {
        return Inertia::render('users/edit-user', ['user' => $user]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(User $user)
    {
        return redirect()->route('users.show', ['user' => $user->id]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UserRequest $request, User $user): RedirectResponse
    {
        $data = $request->except(['is_root', 'password', 'password_confirmation']);
        if ($request->filled('password')) {
            $data['password'] = Hash::make($request->password);
        }
        // impede o usuário de remover o próprio acesso de administrador ou se desativar
        if ((int) $user->id === (int) $request->user()->id) {
            unset($data['roles'], $data['is_active']);
        }
        $user->update($data);
        return redirect()->route('users.show', ['user' => $user->id])->with('success', 'Usuário editado com sucesso');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, User $user)
    {
        if ((int) $user->id === (int) $request->user()->id || $user->is_root) {
            return redirect()->route('users.index')->with('error', 'Este usuário não pode ser excluído.');
        }
        $user->delete();
        return redirect()->route('users.index')->with('success', 'Usuário excluido com sucesso!');
    }

    public function loginuser(Request $request)
    {
        $loginUserData = $request->validate([
            'email' => 'required|string|email',
            'password' => 'required|min:8'
        ]);
        $user = User::where('email', $loginUserData['email'])->first();
        if (!$user || !$user->is_active || !Hash::check($loginUserData['password'], $user->password)) {
            return response()->json([
                'success' => false,
                "result" => []
            ], 401);
        }
        $token = $user->createToken($user->name . '-AuthToken')->plainTextToken;
        
        return response()->json([
            'success' => true,
            'access_token' => $token,
            "result" => $user
        ]);
    }
    
    public function logoutuser(Request $request)
    {
        $request->user()->currentAccessToken()?->delete();
    
        return response()->json([
          "message" => "Sessão encerrada com sucesso"
        ]);
    }

}
