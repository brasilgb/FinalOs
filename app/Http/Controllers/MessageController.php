<?php

namespace App\Http\Controllers;

use App\Models\Message;
use App\Http\Controllers\Controller;
use App\Http\Requests\MessageRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;

class MessageController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $search = $request->get('q');
        $sdate = $request->get('dt');

        $userId = $request->user()->id;

        // Caixa de mensagens: somente as enviadas ou recebidas pelo usuário logado
        $query = Message::where(function ($query) use ($userId) {
            $query->where('sender_id', $userId)->orWhere('recipient_id', $userId);
        })->orderBy('id', 'DESC');

        if ($sdate) {
            $query->whereDate('created_at', $sdate);
        }
        if ($search) {
            $query->where(function ($query) use ($search) {
                if (ctype_digit((string) $search)) {
                    $query->orWhere('id', (int) $search);
                }
                $query->orWhere('title', 'like', "%$search%")
                    ->orWhere('message', 'like', "%$search%")
                    ->orWhereHas('sender', fn ($q) => $q->where('name', 'like', "%$search%"))
                    ->orWhereHas('recipient', fn ($q) => $q->where('name', 'like', "%$search%"));
            });
        }
        $messages = $query->with(['sender', 'recipient'])->paginate(12)->withQueryString();

        return Inertia::render('messages/index', ['messages' => $messages]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $users = User::get();
        return Inertia::render('messages/create-message', ['users' => $users]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(MessageRequest $request): RedirectResponse
    {
        $data = $request->all();
        $data['sender_id'] = $request->user()->id;
        $data['status'] = false;
        Message::create($data);
        return redirect()->route('messages.index')->with('success', 'Mensagem enviada com sucesso');
    }

    /**
     * Display the specified resource.
     */
    public function show(Request $request, Message $message)
    {
        $this->authorizeMessage($request, $message);
        $users = User::get();
        return Inertia::render('messages/edit-message', ['message' => $message, 'users' => $users]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Message $message)
    {
        return redirect()->route('messages.show', ['message' => $message->id]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(MessageRequest $request, Message $message): RedirectResponse
    {
        $this->authorizeMessage($request, $message);
        $data = $request->except('sender_id');
        if ((int) $message->sender_id !== (int) $request->user()->id) {
            // destinatário só pode alterar o status de leitura
            $data = $request->only('status');
        }
        $message->update($data);
        return redirect()->route('messages.show', ['message' => $message->id])->with('success', 'Mensagem editada com sucesso');
    }

    /**
     * Update the specified resource in storage.
     */
    public function read(Request $request, Message $message): RedirectResponse
    {
        $this->authorizeMessage($request, $message);
        $message->update(['status' => $request->boolean('status', true)]);
        return redirect()->route('messages.index')->with('success', 'Mensagem marcada como lida');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, Message $message)
    {
        $this->authorizeMessage($request, $message);
        $message->delete();
        return redirect()->route('messages.index')->with('success', 'Mensagem excluida com sucesso!');
    }

    private function authorizeMessage(Request $request, Message $message): void
    {
        $userId = $request->user()->id;
        abort_unless((int) $message->sender_id === (int) $userId || (int) $message->recipient_id === (int) $userId, 403);
    }
}
