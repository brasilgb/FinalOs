<?php

use App\Models\Customer;
use App\Models\Equipment;
use App\Models\Message;
use App\Models\Order;
use App\Models\User;

function admin(): User
{
    return User::factory()->create(['roles' => 1]);
}

function makeOrder(array $attrs = []): Order
{
    $customer = Customer::create(['name' => 'Cliente Teste', 'phone' => '51999999999']);
    $equipment = Equipment::create(['equipment' => 'Notebook']);

    return Order::create(array_merge([
        'customer_id' => $customer->id,
        'equipment_id' => $equipment->id,
        'defect' => 'Não liga',
        'service_status' => 1,
    ], $attrs));
}

test('manual ids are generated sequentially', function () {
    $a = Customer::create(['name' => 'A']);
    $b = Customer::create(['name' => 'B']);

    expect($a->id)->toBe(1)->and($b->id)->toBe(2);
});

test('an order can be created through the form', function () {
    $this->actingAs(admin());
    $customer = Customer::create(['name' => 'Cliente']);
    $equipment = Equipment::create(['equipment' => 'Celular']);

    $this->post('/orders', [
        'customer_id' => $customer->id,
        'equipment_id' => $equipment->id,
        'defect' => 'Tela quebrada',
    ])->assertRedirect(route('orders.index'));

    $order = Order::first();
    expect($order)->not->toBeNull()
        ->and((int) $order->service_status)->toBe(1);
});

test('delivery date is set only when the order becomes delivered', function () {
    $this->actingAs(admin());
    $order = makeOrder();

    $payload = ['customer_id' => $order->customer_id, 'equipment_id' => $order->equipment_id, 'defect' => 'x'];

    $this->patch("/orders/{$order->id}", [...$payload, 'service_status' => 8])->assertRedirect();
    $delivered = $order->fresh()->delivery_date;
    expect($delivered)->not->toBeNull();

    // salvar de novo não sobrescreve a data de entrega
    $this->travel(2)->days();
    $this->patch("/orders/{$order->id}", [...$payload, 'service_status' => 8]);
    expect($order->fresh()->delivery_date)->toBe($delivered);

    $this->patch("/orders/{$order->id}", [...$payload, 'service_status' => 6]);
    expect($order->fresh()->delivery_date)->toBeNull();
});

test('order search keeps the status filter', function () {
    $this->actingAs(admin());
    makeOrder(['service_status' => 3]);
    makeOrder(['service_status' => 6]);

    $this->get('/orders?status=3&q=Cliente')
        ->assertInertia(fn ($page) => $page->has('orders.data', 1)->where('orders.data.0.service_status', 3));
});

test('order feedback can be toggled', function () {
    $this->actingAs(admin());
    $order = makeOrder();

    $this->patch('/orders/feedback', ['orderid' => $order->id, 'feedback' => 1])->assertRedirect();

    expect((int) $order->fresh()->feedback)->toBe(1);
});

test('mass assignment of protected user fields is blocked', function () {
    $this->actingAs(admin());

    $this->post('/users', [
        'name' => 'Novo',
        'email' => 'novo@example.com',
        'roles' => 2,
        'is_root' => 1,
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ])->assertRedirect(route('users.index'));

    expect((bool) User::where('email', 'novo@example.com')->first()->is_root)->toBeFalse();
});

test('non admin users cannot manage users', function () {
    $this->actingAs(User::factory()->create(['roles' => 2]));

    $this->get('/users')->assertRedirect(route('dashboard'));
});

test('inactive users cannot log in', function () {
    $user = User::factory()->create(['is_active' => 0]);

    $this->post('/login', ['email' => $user->email, 'password' => 'password']);

    $this->assertGuest();
});

test('public registration is closed once an admin exists', function () {
    admin();

    $this->get('/register')->assertRedirect('/login');
    $this->post('/register', [
        'name' => 'Intruso',
        'email' => 'intruso@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ])->assertRedirect('/login');

    expect(User::where('email', 'intruso@example.com')->exists())->toBeFalse();
});

test('users only see and open their own messages', function () {
    $alice = User::factory()->create();
    $bob = User::factory()->create();
    $carol = User::factory()->create();

    $this->actingAs($alice)->post('/messages', [
        'recipient_id' => $bob->id,
        'title' => 'Oi',
        'message' => 'Mensagem',
        'status' => 1,
    ])->assertRedirect(route('messages.index'));

    $message = Message::first();
    expect((int) $message->sender_id)->toBe($alice->id)
        ->and((bool) $message->status)->toBeFalse();

    $this->actingAs($carol)->get("/messages/{$message->id}")->assertForbidden();
    $this->actingAs($carol)->get('/messages')->assertInertia(fn ($page) => $page->has('messages.data', 0));

    $this->actingAs($bob)->get('/messages')->assertInertia(fn ($page) => $page->has('messages.data', 1)->where('notifications', 1));
    $this->actingAs($bob)->patch("/messages/{$message->id}/read", ['status' => 1])->assertRedirect();
    expect((bool) $message->fresh()->status)->toBeTrue();
});

test('api routes require a token', function () {
    $this->getJson('/api/clientes')->assertUnauthorized();
    $this->getJson('/api/empresa')->assertUnauthorized();
});

test('api login returns a token that grants access', function () {
    $user = User::factory()->create();

    $token = $this->postJson('/api/loginuser', ['email' => $user->email, 'password' => 'password'])
        ->assertOk()
        ->json('access_token');

    $this->withToken($token)->getJson('/api/clientes')->assertOk();
});

test('budget lookup uses the real columns', function () {
    $this->actingAs(admin());
    $equipment = Equipment::create(['equipment' => 'Notebook']);
    $service = \App\Models\Service::create(['equipment_id' => $equipment->id, 'service' => 'Formatação']);
    \App\Models\Budget::create(['service_id' => $service->id, 'description' => 'Formatar', 'value' => 120]);

    $this->actingAs(admin(), 'sanctum')->postJson('/api/orcamentos', ['servico' => $service->id])
        ->assertOk()
        ->assertJsonPath('data.servico', 'Formatação')
        ->assertJsonPath('data.descricao', 'Formatar');

    $this->actingAs(admin(), 'sanctum')->postJson('/api/orcamentos', ['servico' => 999])->assertNotFound();
});

test('settings pages create their singleton record', function () {
    $this->actingAs(admin());

    foreach (['/company', '/receipts', '/whatsapp-message', '/other-settings', '/label-printing'] as $url) {
        $this->get($url)->assertOk();
    }
});

function searchFixtures(): array
{
    $equipment = Equipment::create(['equipment' => 'Notebook']);
    $maria = Customer::create(['name' => 'Maria Silva', 'cpf' => '529.982.247-25', 'phone' => '(51) 99999-1001']);
    $empresa = Customer::create(['name' => 'Oficina XPTO Ltda', 'cpf' => '11.222.333/0001-81', 'phone' => '(51) 3333-4444']);

    $o1 = Order::create(['customer_id' => $maria->id, 'equipment_id' => $equipment->id, 'defect' => 'Não liga', 'model' => 'Galaxy A54', 'service_status' => 3]);
    $o2 = Order::create(['customer_id' => $maria->id, 'equipment_id' => $equipment->id, 'defect' => 'Tela', 'service_status' => 6]);
    $o3 = Order::create(['customer_id' => $empresa->id, 'equipment_id' => $equipment->id, 'defect' => 'Lento', 'service_status' => 3]);

    return compact('maria', 'empresa', 'o1', 'o2', 'o3');
}

function orderIds($response): array
{
    return collect($response->viewData('page')['props']['orders']['data'])->pluck('id')->sort()->values()->all();
}

test('orders can be searched by customer document with or without mask', function (string $term, array $expected) {
    $this->actingAs(admin());
    $f = searchFixtures();

    $ids = orderIds($this->get('/orders?q=' . urlencode($term))->assertOk());

    expect($ids)->toBe(array_map(fn ($k) => $f[$k]->id, $expected));
})->with([
    'cpf com máscara' => ['529.982.247-25', ['o1', 'o2']],
    'cpf só dígitos' => ['52998224725', ['o1', 'o2']],
    'cpf parcial' => ['529982', ['o1', 'o2']],
    'cnpj só dígitos' => ['11222333000181', ['o3']],
    'cnpj com máscara' => ['11.222.333/0001-81', ['o3']],
    'telefone' => ['3333-4444', ['o3']],
    'nome parcial' => ['maria', ['o1', 'o2']],
    'nome da empresa' => ['XPTO', ['o3']],
    'modelo' => ['Galaxy', ['o1']],
]);

test('orders can be searched by order number, with or without #', function () {
    $this->actingAs(admin());
    $f = searchFixtures();

    expect(orderIds($this->get('/orders?q=' . $f['o3']->id)))->toBe([$f['o3']->id])
        ->and(orderIds($this->get('/orders?q=%23' . $f['o3']->id)))->toBe([$f['o3']->id]);
});

test('order search combines with customer and status filters', function () {
    $this->actingAs(admin());
    $f = searchFixtures();

    // cliente + status
    expect(orderIds($this->get("/orders?cl={$f['maria']->id}&status=6")))->toBe([$f['o2']->id]);

    // cliente + busca que bate em outro cliente → nada
    expect(orderIds($this->get("/orders?cl={$f['maria']->id}&q=XPTO")))->toBe([]);

    // filtro de cliente informa quem é
    $this->get("/orders?cl={$f['maria']->id}")
        ->assertInertia(fn ($page) => $page->where('filteredCustomer.name', 'Maria Silva'));
});

test('odd search terms do not break the order list', function (string $term) {
    $this->actingAs(admin());
    searchFixtures();

    $this->get('/orders?q=' . urlencode($term))->assertOk();
    $this->get('/orders?cl=' . urlencode($term))->assertOk();
})->with(["'", '%', '_', '1', 'abc"; drop table orders;--', '   ']);

test('customers can be searched by name, document and phone', function () {
    $this->actingAs(admin());
    $f = searchFixtures();

    $ids = fn ($q) => collect($this->get('/customers?q=' . urlencode($q))->viewData('page')['props']['customers']['data'])->pluck('id')->all();

    expect($ids('11222333000181'))->toBe([$f['empresa']->id])
        ->and($ids('529.982.247-25'))->toBe([$f['maria']->id])
        ->and($ids('99999'))->toBe([$f['maria']->id])
        ->and($ids('silva'))->toBe([$f['maria']->id]);
});
