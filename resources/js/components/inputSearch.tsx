import { router, usePage } from "@inertiajs/react";
import { CircleHelp, Search } from "lucide-react";
import { FormEvent, useState } from "react";
import { searchHelp, type SearchHelp } from "@/Utils/searchHelp";
import { Button } from "./ui/button";
import { Input } from "./ui/input";
import { Popover, PopoverContent, PopoverTrigger } from "./ui/popover";

interface SearchProps {
    placeholder: string;
    url: string;
    date?: boolean;
    /** Parâmetros da URL atual que devem ser mantidos ao buscar (ex.: status, cl). */
    keep?: string[];
    /** Ajuda do "?"; por padrão usa a definida para a rota em Utils/searchHelp. */
    help?: SearchHelp | false;
}

function SearchHelpButton({ help }: { help: SearchHelp }) {
    return (
        <Popover>
            <PopoverTrigger asChild>
                <Button
                    type="button"
                    variant="ghost"
                    size="icon"
                    className="h-9 w-9 shrink-0 text-muted-foreground hover:text-foreground"
                    aria-label="Como buscar"
                    title="Como buscar"
                >
                    <CircleHelp className="h-5 w-5" />
                </Button>
            </PopoverTrigger>
            <PopoverContent align="start" className="w-80 text-sm">
                <p className="font-semibold mb-2">{help.title}</p>
                <p className="text-muted-foreground mb-2">Você pode buscar por:</p>
                <ul className="space-y-2">
                    {help.items.map((item) => (
                        <li key={item.label}>
                            <span>{item.label}</span>
                            {item.examples && item.examples.length > 0 && (
                                <div className="mt-1 flex flex-wrap gap-1">
                                    {item.examples.map((example) => (
                                        <code key={example} className="rounded bg-muted px-1.5 py-0.5 text-xs">
                                            {example}
                                        </code>
                                    ))}
                                </div>
                            )}
                        </li>
                    ))}
                </ul>
                {help.tips && help.tips.length > 0 && (
                    <ul className="mt-3 border-t pt-2 space-y-1 text-xs text-muted-foreground">
                        {help.tips.map((tip) => (
                            <li key={tip}>{tip}</li>
                        ))}
                    </ul>
                )}
            </PopoverContent>
        </Popover>
    );
}

export default function InputSearch({ placeholder, url, date, keep = ['status', 'cl', 'st', 'dt'], help }: SearchProps) {
    const helpContent = help === false ? undefined : (help ?? searchHelp[url]);
    const { ziggy } = usePage().props as any;
    const query: Record<string, string> = ziggy?.query ?? {};
    const [term, setTerm] = useState<string>(query.q ?? "");
    const [processing, setProcessing] = useState(false);

    function handleSubmit(e: FormEvent) {
        e.preventDefault();

        // mantém os filtros ativos e volta para a página 1
        const params: Record<string, string> = {};
        keep.forEach((key) => {
            if (query[key]) params[key] = query[key];
        });
        const value = term.trim();
        if (value) params.q = value;

        router.get(route(url), params, {
            preserveState: true,
            preserveScroll: true,
            onStart: () => setProcessing(true),
            onFinish: () => setProcessing(false),
        });
    }

    return (
        <form onSubmit={handleSubmit} className="flex items-center gap-1 w-72 sm:w-96 lg:w-[30rem] max-w-full">
            <div className='relative flex-1 min-w-0'>
                <Input
                    className="pr-10"
                    name="search"
                    value={term}
                    onChange={(e) => setTerm(e.target.value)}
                    type={date ? "date" : "search"}
                    placeholder={placeholder}
                    autoComplete="off"
                />
                <div className='absolute h-full border-l right-0 top-0 flex items-center justify-center w-8'>
                    <Button type="submit" variant={'default'} size={'icon'} disabled={processing} className='rounded-l-none'>
                        <Search className='right-1' />
                    </Button>
                </div>
            </div>
            {helpContent && <SearchHelpButton help={helpContent} />}
        </form>
    );
};
