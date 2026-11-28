export interface SearchHelpItem {
    label: string;
    examples?: string[];
}

export interface SearchHelp {
    title: string;
    items: SearchHelpItem[];
    tips?: string[];
}

const customerItems: SearchHelpItem[] = [
    { label: 'Nome do cliente ou do contato (parte do nome)', examples: ['maria', 'silva'] },
    { label: 'CPF ou CNPJ, com ou sem pontuação (mín. 3 dígitos)', examples: ['529.982.247-25', '52998224725', '11222333000181'] },
    { label: 'Telefone, WhatsApp ou telefone do contato', examples: ['(51) 99999-1001', '999991001'] },
    { label: 'E-mail', examples: ['maria@'] },
];

/** Ajuda exibida no "?" ao lado da busca, por rota da listagem. */
export const searchHelp: Record<string, SearchHelp> = {
    'orders.index': {
        title: 'Buscar ordens',
        items: [
            { label: 'Número da ordem', examples: ['123', '#123'] },
            ...customerItems,
            { label: 'Modelo do equipamento', examples: ['Galaxy A54'] },
            { label: 'Defeito relatado', examples: ['não liga'] },
            { label: 'Tipo de equipamento', examples: ['Notebook'] },
        ],
        tips: [
            'A busca mantém o filtro de status e o cliente selecionado.',
            'Use "Todas as ordens" no filtro de status ou "Limpar filtros" para ver tudo.',
        ],
    },
    'customers.index': {
        title: 'Buscar clientes',
        items: customerItems,
        tips: ['Não diferencia maiúsculas de minúsculas.'],
    },
    'schedules.index': {
        title: 'Buscar agendamentos',
        items: [
            { label: 'Número do agendamento', examples: ['15'] },
            { label: 'Serviço', examples: ['visita técnica'] },
            ...customerItems,
            { label: 'Nome do técnico', examples: ['joão'] },
        ],
        tips: ['A busca mantém os filtros de status e cliente.'],
    },
    'messages.index': {
        title: 'Buscar mensagens',
        items: [
            { label: 'Número da mensagem', examples: ['8'] },
            { label: 'Título ou texto da mensagem', examples: ['orçamento'] },
            { label: 'Nome do remetente ou do destinatário', examples: ['admin'] },
        ],
        tips: ['Só aparecem mensagens enviadas ou recebidas por você.'],
    },
    'users.index': {
        title: 'Buscar usuários',
        items: [{ label: 'Nome do usuário (parte do nome)', examples: ['ana'] }],
    },
    'register-brands.index': {
        title: 'Buscar marcas',
        items: [{ label: 'Nome da marca', examples: ['samsung'] }],
    },
    'register-equipments.index': {
        title: 'Buscar equipamentos',
        items: [{ label: 'Nome do equipamento', examples: ['notebook'] }],
    },
    'register-models.index': {
        title: 'Buscar modelos',
        items: [{ label: 'Nome do modelo', examples: ['galaxy'] }],
    },
    'register-services.index': {
        title: 'Buscar serviços',
        items: [{ label: 'Nome do serviço', examples: ['formatação'] }],
    },
    'register-checklists.index': {
        title: 'Buscar checklists',
        items: [{ label: 'Texto do checklist', examples: ['câmera'] }],
    },
    'register-budgets.index': {
        title: 'Buscar orçamentos',
        items: [
            { label: 'Descrição do orçamento', examples: ['troca de tela'] },
            { label: 'Nome do serviço', examples: ['formatação'] },
        ],
    },
};
