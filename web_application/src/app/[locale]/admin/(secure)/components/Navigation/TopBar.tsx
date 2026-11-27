'use client';
import { useTranslations } from 'next-intl';

import LanguageSelector from '@/app/components/LanguageSelector';
import ThemeSwitcher from '@/app/components/ThemeSwitcher';
import IconMenu from '/public/svg/menu.svg';
import IconClose from '/public/svg/close_new.svg';
import { useMenu } from './MenuProvider';
import ClubLogo from './ClubLogo';
import ProfileMenu from '../ProfileMenu';
import NavigationToggle from './NavigationToggle';
import ClubSwitcher from './ClubSwitcher';
import type { ManagedClub } from '@/services/admin-api';

interface TopBarProps {
    clubLogoUrl?: string;
    clubTitle?: string;
    userName?: string;
    // clubs the user manages; the switcher is shown for more than one
    managedClubs?: ManagedClub[];
}

export default function TopBar({
    clubLogoUrl,
    clubTitle,
    userName,
    managedClubs = [],
}: TopBarProps) {
    const t = useTranslations();
    const { isOpen, toggleMenu } = useMenu();

    return (
        <header className="shadow-topbar backdrop-blur-topbar bg-bgSurfaceGlassStrong md:bg-bgSurfaceGlassSubtle relative z-20 flex w-full shrink-0 items-center justify-between">
            <div className="flex items-center px-4 py-3">
                <ClubLogo logoUrl={clubLogoUrl} title={clubTitle} />
                {managedClubs.length > 1 && (
                    <ClubSwitcher clubs={managedClubs} />
                )}
            </div>

            <div className="text-textSecondary flex items-center px-4">
                <ThemeSwitcher />
                <LanguageSelector showLang={true} showArrow={true} />

                <ProfileMenu userName={userName} showArrow={true} />

                <div className="flex items-center md:hidden">
                    <NavigationToggle
                        icon={isOpen ? IconClose : IconMenu}
                        onClick={toggleMenu}
                        aria-expanded={isOpen}
                        aria-controls="main-navigation"
                        aria-label={
                            isOpen
                                ? t('admin.close_navigation')
                                : t('admin.open_navigation')
                        }
                    />
                </div>
            </div>
        </header>
    );
}
