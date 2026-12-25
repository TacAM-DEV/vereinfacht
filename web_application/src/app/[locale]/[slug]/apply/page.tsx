import { ApplicationProvider } from '@/hooks/application/ApplicationProvider';
import { TabsProvider } from '@/hooks/tabs/TabsProvider';
import ClubApplyTabbedForm from './components/ClubApplyTabbedForm';
import { fetchClubDataOrFail } from '@/actions/fetchClubDataOrFail';
import { ClubPageParams } from '@/types/params';
import ClubHeader from '@/app/components/ClubHeader';
import MessageBox from '@/app/components/MessageBox';
import { getTranslations } from 'next-intl/server';

interface ClubPageProps {
    params: ClubPageParams;
}

export default async function ClubPage({ params }: ClubPageProps) {
    const { slug, locale } = await params;
    const club = await fetchClubDataOrFail(slug, locale);

    if (!club.membershipTypes?.length) {
        const t = await getTranslations();

        return (
            <div className="flex-1 pb-10">
                <ClubHeader club={club} />
                <div className="mx-auto max-w-4xl px-6">
                    <MessageBox
                        preset="hint"
                        message={t('application.no_membership_types')}
                    />
                </div>
            </div>
        );
    }

    return (
        <div className="flex-1 pb-10">
            <ApplicationProvider club={club}>
                <TabsProvider>
                    <ClubHeader club={club} />
                    <ClubApplyTabbedForm club={club} />
                </TabsProvider>
            </ApplicationProvider>
        </div>
    );
}
