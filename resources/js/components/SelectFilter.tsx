import * as React from "react"

import {
    Select,
    SelectContent,
    SelectGroup,
    SelectItem,
    SelectLabel,
    SelectTrigger,
    SelectValue,
} from "@/components/ui/select"
import { statusServico } from "@/Utils/dataSelect"
import { router, usePage } from "@inertiajs/react";

export default function SelectFilter() {
    const { ziggy } = usePage().props as any;
    const { status, q, cl } = (ziggy as any).query ?? {};

    function handleSubmit(value: string) {
        // mantém a busca e o cliente filtrado; "0" remove o filtro de status
        const params: Record<string, string> = {};
        if (q) params.q = q;
        if (cl) params.cl = cl;
        if (value !== "0") params.status = value;

        router.get(route('orders.index'), params, { preserveScroll: true });
    }

    return (
        <div className="flex items-center space-x-2">
            <Select value={status ? `${status}` : undefined} onValueChange={(value) => handleSubmit(value)}>
                <SelectTrigger className="w-full">
                    <SelectValue placeholder="Filtrar ordem por status" />
                </SelectTrigger>
                <SelectContent>
                    <SelectGroup>
                        <SelectItem value="0">Todas as ordens</SelectItem>
                        <SelectLabel>Feedback</SelectLabel>
                        <SelectItem value="999">Listar Feedback</SelectItem>
                        <SelectLabel>Status</SelectLabel>
                        {statusServico.map((status) => (
                            <SelectItem key={status.value} value={`${status.value}`}>
                                {status.label}
                            </SelectItem>
                        ))}
                    </SelectGroup>
                </SelectContent>
            </Select>
            {/* <button type="button" onClick={handleSubmit} >
                <Filter className="w-5 h-5 text-gray-500" />
            </button> */}
        </div>
    )
}

