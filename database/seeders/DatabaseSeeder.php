<?php

namespace Database\Seeders;

use App\Models\Brand;
use App\Models\Budget;
use App\Models\Checklist;
use App\Models\Company;
use App\Models\Customer;
use App\Models\EQModel;
use App\Models\Equipment;
use App\Models\Message;
use App\Models\Order;
use App\Models\Other;
use App\Models\Receipt;
use App\Models\Schedule;
use App\Models\Service;
use App\Models\User;
use App\Models\WhatsappMessage;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Dados de teste: um administrador, um técnico e dois registros de cada cadastro.
 * Pode ser executado mais de uma vez sem duplicar (busca pela chave natural).
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Usuários (senha: password)
        $admin = User::firstOrCreate(['email' => 'admin@example.com'], [
            'name' => 'Administrador',
            'telephone' => '(51) 3333-1111',
            'whatsapp' => '5551999990001',
            'roles' => 1,
            'is_active' => true,
            'password' => Hash::make('password'),
            'email_verified_at' => now(),
        ]);

        $tecnico = User::firstOrCreate(['email' => 'tecnico@example.com'], [
            'name' => 'Técnico',
            'telephone' => '(51) 3333-2222',
            'whatsapp' => '5551999990002',
            'roles' => 3,
            'is_active' => true,
            'password' => Hash::make('password'),
            'email_verified_at' => now(),
        ]);

        // Configurações (registro único usado pelas telas de configuração)
        Company::firstOrCreate(['cnpj' => '11.222.333/0001-81'], [
            'shortname' => 'EPlus',
            'companyname' => 'EPlus Assistência Técnica Ltda',
            'cep' => '95890-000',
            'state' => 'RS',
            'city' => 'Teutônia',
            'district' => 'Centro',
            'street' => 'Rua Principal',
            'number' => '100',
            'telephone' => '(51) 3333-0000',
            'whatsapp' => '5551999990000',
            'email' => 'contato@example.com',
        ]);

        if (! WhatsappMessage::exists()) {
            WhatsappMessage::create([
                'generatedbudget' => 'Olá! O orçamento do seu equipamento está pronto. Entre em contato para aprovar.',
                'servicecompleted' => 'Olá! O serviço no seu equipamento foi concluído e já pode ser retirado.',
            ]);
        }

        if (! Receipt::exists()) {
            Receipt::create([
                'receivingequipment' => 'Declaro que entreguei o equipamento descrito acima para análise técnica.',
                'equipmentdelivery' => 'Declaro que recebi o equipamento descrito acima em perfeito funcionamento.',
                'budgetissuance' => 'Orçamento válido por 10 dias a partir da data de emissão.',
            ]);
        }

        if (! Other::exists()) {
            Other::create(['navigation' => false, 'budget' => true]);
        }

        // Equipamentos (ids 1 e 2 alimentam o gráfico do dashboard: 1 = celular, 2 = desktop)
        $celular = Equipment::firstOrCreate(['equipment' => 'Celular']);
        $desktop = Equipment::firstOrCreate(['equipment' => 'Desktop']);

        // Marcas e modelos
        $samsung = Brand::firstOrCreate(['brand' => 'Samsung']);
        $dell = Brand::firstOrCreate(['brand' => 'Dell']);

        $galaxy = EQModel::firstOrCreate(['model' => 'Galaxy A54'], ['brand_id' => $samsung->id]);
        $optiplex = EQModel::firstOrCreate(['model' => 'OptiPlex 3080'], ['brand_id' => $dell->id]);

        // Serviços
        $trocaTela = Service::firstOrCreate(['service' => 'Troca de tela'], ['equipment_id' => $celular->id]);
        $formatacao = Service::firstOrCreate(['service' => 'Formatação'], ['equipment_id' => $desktop->id]);

        // Checklists
        Checklist::firstOrCreate(['checklist' => 'Tela, câmera, alto-falante, microfone, carregamento'], ['equipment_id' => $celular->id]);
        Checklist::firstOrCreate(['checklist' => 'Liga, vídeo, USB, rede, áudio'], ['equipment_id' => $desktop->id]);

        // Orçamentos
        Budget::firstOrCreate(['service_id' => $trocaTela->id, 'eqmodel_id' => $galaxy->id], [
            'brand_id' => $samsung->id,
            'description' => 'Troca de tela original Galaxy A54',
            'value' => 650.00,
        ]);
        Budget::firstOrCreate(['service_id' => $formatacao->id, 'eqmodel_id' => $optiplex->id], [
            'brand_id' => $dell->id,
            'description' => 'Formatação com backup e instalação do Windows',
            'value' => 150.00,
        ]);

        // Clientes (CPFs válidos de teste)
        $maria = Customer::firstOrCreate(['cpf' => '529.982.247-25'], [
            'name' => 'Maria Silva',
            'email' => 'maria@example.com',
            'birth' => '1985-04-12',
            'cep' => '95890-000',
            'state' => 'RS',
            'city' => 'Teutônia',
            'district' => 'Centro',
            'street' => 'Rua das Flores',
            'number' => 120,
            'phone' => '(51) 99999-1001',
            'whatsapp' => '5551999991001',
        ]);
        $joao = Customer::firstOrCreate(['cpf' => '111.444.777-35'], [
            'name' => 'João Souza',
            'email' => 'joao@example.com',
            'birth' => '1990-09-30',
            'cep' => '95890-000',
            'state' => 'RS',
            'city' => 'Teutônia',
            'district' => 'Languiru',
            'street' => 'Av. Brasil',
            'number' => 450,
            'phone' => '(51) 99999-1002',
            'whatsapp' => '5551999991002',
        ]);

        // Ordens de serviço
        Order::firstOrCreate(['customer_id' => $maria->id, 'defect' => 'Tela trincada após queda'], [
            'equipment_id' => $celular->id,
            'model' => 'Galaxy A54',
            'state_conservation' => 'Riscos na traseira',
            'accessories' => 'Capinha',
            'budget_description' => 'Troca de tela original',
            'budget_value' => 650.00,
            'service_status' => 3, // Orçamento gerado
            'delivery_forecast' => now()->addDays(5)->toDateString(),
            'responsible_technician' => (string) $tecnico->id,
        ]);
        Order::firstOrCreate(['customer_id' => $joao->id, 'defect' => 'Computador lento e travando'], [
            'equipment_id' => $desktop->id,
            'model' => 'OptiPlex 3080',
            'state_conservation' => 'Bom estado',
            'accessories' => 'Cabo de força',
            'budget_description' => 'Formatação com backup',
            'budget_value' => 150.00,
            'services_performed' => 'Backup, formatação e instalação do Windows',
            'service_value' => 150.00,
            'service_cost' => 150.00,
            'service_status' => 8, // Entregue (aparece na lista de feedback)
            'delivery_date' => now()->subDays(5),
            'responsible_technician' => (string) $tecnico->id,
        ]);

        // Agendamentos
        Schedule::firstOrCreate(['customer_id' => $maria->id, 'service' => 'Visita técnica'], [
            'user_id' => $tecnico->id,
            'schedules' => now()->addDays(2)->setTime(9, 0),
            'details' => 'Configurar rede Wi-Fi na residência',
            'status' => 1,
            'responsible_technician' => (string) $tecnico->id,
        ]);
        Schedule::firstOrCreate(['customer_id' => $joao->id, 'service' => 'Instalação de impressora'], [
            'user_id' => $tecnico->id,
            'schedules' => now()->addDays(3)->setTime(14, 30),
            'details' => 'Instalar e configurar impressora multifuncional',
            'status' => 1,
            'responsible_technician' => (string) $tecnico->id,
        ]);

        // Mensagens
        Message::firstOrCreate(['title' => 'Bem-vindo'], [
            'sender_id' => $admin->id,
            'recipient_id' => $tecnico->id,
            'message' => 'Olá! Confira as ordens atribuídas a você.',
            'status' => false,
        ]);
        Message::firstOrCreate(['title' => 'Ordem pronta'], [
            'sender_id' => $tecnico->id,
            'recipient_id' => $admin->id,
            'message' => 'A ordem do João foi concluída e entregue.',
            'status' => false,
        ]);
    }
}
