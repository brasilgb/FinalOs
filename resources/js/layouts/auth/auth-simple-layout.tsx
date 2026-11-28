import { Link, usePage } from '@inertiajs/react';
import { type PropsWithChildren } from 'react';

interface AuthLayoutProps {
    name?: string;
    title?: string;
    description?: string;
}

type AuthPageProps = {
    name?: string;
    company?: { shortname?: string | null; companyname?: string | null; logo?: string | null } | null;
    flash?: { message?: string | null; error?: string | null };
};

const brandImage = '/static/auth-hero.webp';
const brandMessage = 'Sua assistência técnica mais organizada e produtiva.';

export default function AuthSimpleLayout({ children, title, description }: PropsWithChildren<AuthLayoutProps>) {
    const { company, flash, name } = usePage<AuthPageProps>().props;
    const brandName: string = company?.shortname || company?.companyname || name || 'Ordens de Serviço';
    const logoSrc = company?.logo ? `/storage/logos/${company.logo}` : '/static/logo-default.svg';

    return (
        <div className="auth-shell" style={{ backgroundImage: `url('${brandImage}')` }}>
            <div className="auth-overlay" aria-hidden="true" />
            <main className="auth-card">
                <Link href={route('dashboard')} className="auth-brand" aria-label={`${brandName}: início`}>
                    <img src={logoSrc} alt={`Logo ${brandName}`} width={64} height={64} />
                    <span className="auth-brand-name">{brandName}</span>
                </Link>
                <header className="auth-header">
                    <p className="auth-brand-message">{brandMessage}</p>
                    <h1>{title}</h1>
                    {description && <p className="auth-description">{description}</p>}
                </header>
                {flash?.error && (
                    <div role="alert" className="auth-alert auth-alert--error">
                        {flash.error}
                    </div>
                )}
                {flash?.message && (
                    <div role="status" className="auth-alert auth-alert--success">
                        {flash.message}
                    </div>
                )}
                <div className="auth-content">{children}</div>
            </main>
        </div>
    );
}
