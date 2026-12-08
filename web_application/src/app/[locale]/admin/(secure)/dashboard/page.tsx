import { getCurrentClub } from '@/actions/clubs/getCurrent';
import Loading from '@/app/[locale]/loading';
import { auth } from '@/utils/auth';
import { redirect, unstable_rethrow } from 'next/navigation';
import { getLocale } from 'next-intl/server';
import { AdminApi, DashboardLinkResource } from '@/services/admin-api';
import CardDashboardLink from '../components/CardDashboardLink';
import { getApplyUrl } from '@/utils/apply-url';
import CardVisitApplyForm from '../components/CardVisitApplyForm';
import CardVisitClubWebsite from '../components/CardVisitClubWebsite';

/**
 * The support buttons of the admin console; the dashboard is shown without
 * them if they cannot be loaded.
 */
async function getDashboardLinks(
    accessToken: string,
    clubId: string | number,
): Promise<DashboardLinkResource[]> {
    try {
        const api = new AdminApi(accessToken, clubId);
        api.setLocale(await getLocale());

        return (await api.getDashboardLinks()).data;
    } catch (error) {
        // e.g. the redirect to the login when the session has expired
        unstable_rethrow(error);
        console.error('Could not load the dashboard links.', error);

        return [];
    }
}

export default async function DashboardPage() {
    const session = await auth();

    if (!session || !session.club_id) {
        return redirect('/login');
    }

    const club = await getCurrentClub();
    const dashboardLinks = await getDashboardLinks(
        session.accessToken,
        session.club_id,
    );

    if (!club) {
        return <Loading />;
    }

    // Built by the web application itself, so it matches the current environment
    // (e.g. http://localhost:3000 in development).
    const applyUrl = club.slug
        ? await getApplyUrl(club.slug, await getLocale())
        : null;

    return (
        <div className="col-span-2 flex flex-col gap-4">
            <div className="grid w-full auto-rows-[12rem] gap-6 sm:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-4">
                {applyUrl != null && <CardVisitApplyForm url={applyUrl} />}
                {club?.websiteUrl != null && (
                    <CardVisitClubWebsite
                        url={club.websiteUrl}
                        logoUrl={club.logoUrl}
                    />
                )}
                {dashboardLinks.map((link, index) => (
                    <CardDashboardLink
                        key={link.id}
                        link={link.attributes}
                        // the support buttons start in a new row
                        className={index === 0 ? 'col-start-1' : undefined}
                    />
                ))}
            </div>
        </div>
    );
}
