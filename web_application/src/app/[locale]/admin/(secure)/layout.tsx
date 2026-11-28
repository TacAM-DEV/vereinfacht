import { getCurrentClub } from '@/actions/clubs/getCurrent';
import Navigation from '@/app/[locale]/admin/(secure)/components/Navigation/Navigation';
import {
    defaultClubPrimaryColor,
    hexToCssString,
    shouldUseDarkMode,
} from '@/utils/colors';
import { PropsWithChildren } from 'react';
import ContentContainer from './components/ContentContainer';
import { auth } from '@/utils/auth';
import { AdminApi } from '@/services/admin-api';
import { MenuProvider } from './components/Navigation/MenuProvider';
import TopBar from './components/Navigation/TopBar';
import HydrationMarker from '@/app/components/HydrationMarker';

export default async function SecureLayout({ children }: PropsWithChildren) {
    const club = await getCurrentClub();
    const session = await auth();
    const managedClubs = session
        ? (
              await new AdminApi(
                  session.accessToken,
                  session.club_id,
              ).getManagedClubs()
          ).data
        : [];
    const clubPrimaryColor = club?.primaryColor ?? defaultClubPrimaryColor;

    return (
        <MenuProvider>
            <div
                style={{
                    // @ts-expect-error: custom properties are not typed
                    ['--color-primary-500']: hexToCssString(clubPrimaryColor),
                }}
                className={[
                    'bg-backgroundGradient flex min-h-screen w-full flex-col',
                    shouldUseDarkMode(clubPrimaryColor) ? 'dark-primary' : '',
                ].join(' ')}
            >
                <TopBar
                    clubLogoUrl={club?.logoUrl}
                    clubTitle={club?.title}
                    userName={session?.user?.attributes?.name}
                    managedClubs={managedClubs}
                />

                <div className="flex w-full flex-1 flex-col overflow-hidden md:flex-row">
                    <Navigation />
                    <div className="flex w-full flex-1 flex-col overflow-y-auto">
                        <ContentContainer>
                            {children}
                            <HydrationMarker />
                        </ContentContainer>
                    </div>
                </div>
            </div>
        </MenuProvider>
    );
}
