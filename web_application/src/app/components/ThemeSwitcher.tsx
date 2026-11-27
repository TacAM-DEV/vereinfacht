'use client';

import { useTranslations } from 'next-intl';
import { useTheme } from 'next-themes';
import { useSyncExternalStore } from 'react';
import { Monitor, Moon, Sun } from 'lucide-react';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/app/components/DropdownMenu';

const themes = [
    { value: 'light', Icon: Sun },
    { value: 'dark', Icon: Moon },
    { value: 'system', Icon: Monitor },
] as const;

export default function ThemeSwitcher() {
    const t = useTranslations();
    const { theme, resolvedTheme, setTheme } = useTheme();
    // the theme is only known on the client – avoid a hydration mismatch
    const mounted = useSyncExternalStore(
        () => () => {},
        () => true,
        () => false,
    );

    const CurrentIcon = mounted && resolvedTheme === 'dark' ? Moon : Sun;

    return (
        <DropdownMenu>
            <DropdownMenuTrigger
                className="flex cursor-pointer items-center px-3 py-2"
                data-cy="theme-switcher"
                title={t('general.theme.label')}
                aria-label={t('general.theme.label')}
            >
                <CurrentIcon className="h-5 w-5" />
            </DropdownMenuTrigger>
            <DropdownMenuContent align="end">
                {themes.map(({ value, Icon }) => (
                    <DropdownMenuItem key={value} asChild>
                        <button
                            type="button"
                            onClick={() => setTheme(value)}
                            className="flex w-full items-center gap-x-2"
                            data-cy={`theme-switcher-${value}`}
                            aria-pressed={mounted && theme === value}
                        >
                            <Icon className="h-4 w-4" />
                            {t(`general.theme.${value}`)}
                        </button>
                    </DropdownMenuItem>
                ))}
            </DropdownMenuContent>
        </DropdownMenu>
    );
}
