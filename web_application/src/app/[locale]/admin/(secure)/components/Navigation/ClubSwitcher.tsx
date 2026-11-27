'use client';

import { useTranslations } from 'next-intl';
import { SessionProvider, useSession } from 'next-auth/react';
import { useState } from 'react';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/app/components/DropdownMenu';
import Text from '@/app/components/Text/Text';
import { useRouter } from '@/i18n/navigation';
import type { ManagedClub } from '@/services/admin-api';
import IconChevronDown from '/public/svg/chevron_down.svg';

interface ClubSwitcherProps {
    clubs: ManagedClub[];
}

/**
 * Lets users that are club admin in more than one club choose the club they
 * manage. The choice is stored in the session (club_id) and sent to the API
 * with every request (X-Club-Id header).
 */
export default function ClubSwitcher(props: ClubSwitcherProps) {
    return (
        <SessionProvider>
            <ClubSwitcherMenu {...props} />
        </SessionProvider>
    );
}

function ClubSwitcherMenu({ clubs }: ClubSwitcherProps) {
    const t = useTranslations();
    const router = useRouter();
    const { update } = useSession();
    const [isSwitching, setIsSwitching] = useState(false);
    const current = clubs.find((club) => club.current);

    async function switchClub(club: ManagedClub) {
        if (club.current || isSwitching) {
            return;
        }

        setIsSwitching(true);

        try {
            await update({ club_id: club.id });
            // pages of the previous club (e.g. a member's detail page) do not
            // exist in the new club, so start on the dashboard
            router.push('/admin/dashboard');
            router.refresh();
        } finally {
            setIsSwitching(false);
        }
    }

    return (
        <DropdownMenu>
            <DropdownMenuTrigger
                className="flex min-w-0 cursor-pointer items-center gap-x-2 px-2 py-2 md:px-3"
                aria-label={t('admin.switch_club')}
                disabled={isSwitching}
                data-cy="club-switcher"
            >
                <Text
                    preset="label"
                    className="max-w-24 truncate sm:max-w-40 md:max-w-64"
                >
                    {current?.title ?? t('admin.switch_club')}
                </Text>
                <IconChevronDown />
            </DropdownMenuTrigger>
            <DropdownMenuContent align="start">
                {clubs.map((club) => (
                    <DropdownMenuItem key={club.id} asChild>
                        <button
                            type="button"
                            onClick={() => switchClub(club)}
                            className={[
                                'w-full',
                                club.current ? 'font-semibold' : '',
                            ].join(' ')}
                            aria-current={club.current ? 'true' : undefined}
                            data-cy={`club-switcher-${club.id}`}
                        >
                            {club.title}
                        </button>
                    </DropdownMenuItem>
                ))}
            </DropdownMenuContent>
        </DropdownMenu>
    );
}
