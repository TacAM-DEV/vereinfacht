import { getDefaultMetadata } from '@/utils/metadata';
import { hasLocale } from 'next-intl';
import { Metadata } from 'next';
import { NextIntlClientProvider } from 'next-intl';
import { getMessages, setRequestLocale } from 'next-intl/server';
import localFont from 'next/font/local';
import { notFound } from 'next/navigation';
import { ReactNode } from 'react';
import { routing } from '@/i18n/routing';
import '@/globals.css';
import { Toaster } from '@/hooks/toast/toaster';
import { NuqsAdapter } from 'nuqs/adapters/next/app';
import { cn } from '@/utils/shadcn';
import ThemeProvider from '@/app/components/ThemeProvider';
import HydrationMarker from '@/app/components/HydrationMarker';

interface Props {
    children: ReactNode;
    params: Promise<{ locale: string }>;
}

export const metadata: Metadata = getDefaultMetadata();

const font = localFont({
    src: '../../fonts/Rubik-VariableFont_wght.ttf',
    variable: '--font-rubik',
    display: 'swap',
});

const fontFunnel = localFont({
    src: '../../fonts/FunnelDisplay-VariableFont_wght.ttf',
    variable: '--font-display',
    display: 'swap',
});

export function generateStaticParams() {
    return routing.locales.map((locale) => ({ locale }));
}

export default async function LocaleLayout({ children, params }: Props) {
    const { locale } = await params;

    if (!hasLocale(routing.locales, locale)) {
        notFound();
    }

    setRequestLocale(locale);
    const messages = await getMessages();

    return (
        // next-themes sets the theme class on <html> before hydration
        <html
            lang={locale}
            className={cn(font.variable, fontFunnel.variable)}
            suppressHydrationWarning
        >
            <body className="bg-white font-sans text-slate-900 antialiased">
                <ThemeProvider
                    attribute="class"
                    defaultTheme="light"
                    enableSystem
                    disableTransitionOnChange
                >
                    <NextIntlClientProvider locale={locale} messages={messages}>
                        <NuqsAdapter>{children}</NuqsAdapter>
                        <Toaster />
                        <HydrationMarker />
                    </NextIntlClientProvider>
                </ThemeProvider>
            </body>
        </html>
    );
}
