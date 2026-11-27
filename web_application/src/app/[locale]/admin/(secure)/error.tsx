'use client'; // Error components must be Client components

import { useTranslations } from 'next-intl';
import { useRouter } from 'next/navigation';
import { startTransition, useEffect } from 'react';
import Button from '@/app/components/Button/Button';
import MessageBox from '@/app/components/MessageBox';
import Text from '@/app/components/Text/Text';
import IconRefresh from '/public/svg/refresh.svg';

interface Props {
    error: Error & { digest?: string };
    reset: () => void;
}

/**
 * Error box for the club management. It replaces only the page content, so
 * navigation and top bar stay usable when loading data for a page fails.
 */
export default function AdminError({ error, reset }: Props) {
    const t = useTranslations();
    const router = useRouter();

    useEffect(() => {
        console.error(error);
    }, [error]);

    function retry() {
        // reset() alone only re-renders on the client, the data of a server
        // component has to be fetched again via refresh().
        startTransition(() => {
            router.refresh();
            reset();
        });
    }

    return (
        <div className="col-span-2 flex max-w-xl flex-col gap-4" role="alert">
            <Text preset="headline">{t('error.headline')}</Text>
            <Text>{t('error.description')}</Text>
            {process.env.NODE_ENV === 'development' &&
                Boolean(error.message) && (
                    <MessageBox
                        preset="error"
                        className="w-full"
                        message={error.message}
                    />
                )}
            {Boolean(error.digest) && (
                <Text className="text-sm text-slate-500">
                    {t('error.reference', { digest: error.digest ?? '' })}
                </Text>
            )}
            <Button
                icon={<IconRefresh className="h-5 w-5 stroke-slate-900" />}
                onClick={retry}
                iconLeft
                className="self-start"
            >
                {t('error.try_again')}
            </Button>
        </div>
    );
}
