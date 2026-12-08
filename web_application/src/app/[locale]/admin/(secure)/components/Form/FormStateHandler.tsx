'use client';

import { useTranslations } from 'next-intl';
import { useToast } from '@/hooks/toast/use-toast';
import { keepToastAcrossPageLoad } from '@/hooks/toast/pending-toast';
import type { FormActionState } from '@/types/form-actions';
import { useRouter } from 'next/navigation';
import { useEffect } from 'react';
import { getI18nNamespace } from '@/utils/strings';

interface Props {
    state: FormActionState;
    translationKey?: string;
    type?: 'create' | 'update' | 'delete' | 'action';
    customNotificationTranslationKey?: string;
    onSuccess?: () => void;
    routingOnSuccess?: 'back' | 'reload';
}

export default function FormStateHandler({
    state,
    type,
    translationKey,
    customNotificationTranslationKey,
    onSuccess,
    routingOnSuccess = 'back',
}: Props) {
    const { toast } = useToast();
    const t = useTranslations();
    const router = useRouter();
    const translationParams = {
        resource: t(`${getI18nNamespace(translationKey ?? '')}.title.one`),
    };

    useEffect(() => {
        if (state.success) {
            const successToast = {
                variant: 'success' as const,
                description: t(
                    `${
                        customNotificationTranslationKey ??
                        `notification.resource.${type}`
                    }.success`,

                    // @ts-expect-error: state object structure unknown, but spreading it for translation parameters is intended
                    translationKey ? translationParams : { ...state },
                ),
            };

            if (routingOnSuccess === 'reload') {
                keepToastAcrossPageLoad(successToast);
                window.location.reload();
                return;
            }

            toast(successToast);

            if (onSuccess) {
                onSuccess();
                return;
            } else {
                // going back can load a new document (e.g. when the form was
                // opened directly) – keep the toast for the next page then
                keepToastAcrossPageLoad(successToast);
                router.back();
            }
        }

        if (state.errors != null) {
            const errorMessage = t(
                `${
                    customNotificationTranslationKey ??
                    `notification.resource.${type}`
                }.error`,
                // @ts-expect-error: state object structure unknown, but spreading it for translation parameters is intended
                translationKey ? translationParams : { ...state },
            );
            // an error without a field (e.g. why the API refused to delete
            // something) is shown below the message
            const generalError = state.errors.general?.[0];

            toast({
                variant: 'error',
                ...(generalError
                    ? { title: errorMessage, description: generalError }
                    : { description: errorMessage }),
            });
        }
    }, [state]);

    return <></>;
}
