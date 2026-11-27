'use client';
import { useTranslations } from 'next-intl';

import { PropsWithChildren, useState } from 'react';
import CancelButton from './CancelButton';
import type { FormActionState } from '@/types/form-actions';
import FormStateHandler from './FormStateHandler';
import SubmitButton from './SubmitButton';
import { useSubmitWithoutReset } from '@/hooks/useSubmitWithoutReset';

type RoutingOnSuccess = 'back' | 'reload';

interface Props extends PropsWithChildren {
    state: FormActionState;
    action: (payload: FormData) => void;
    type: 'create' | 'update' | 'delete';
    translationKey: string;
    loading?: boolean;
    submitLabel?: string;
}

export default function ActionForm({
    state,
    action,
    type,
    children,
    translationKey,
    loading = false,
}: Props) {
    const t = useTranslations();
    const { handleSubmit, isPending } = useSubmitWithoutReset(action);
    const [routingOnSuccess, setRoutingOnSuccess] =
        useState<RoutingOnSuccess>('back');

    return (
        <form
            onSubmit={handleSubmit}
            className="col-span-2 container mt-4 flex h-full flex-col gap-8"
        >
            <FormStateHandler
                state={state}
                translationKey={translationKey}
                type={type}
                routingOnSuccess={routingOnSuccess}
            />
            {children}
            <div className="mt-auto flex flex-wrap justify-end gap-4 self-end">
                <CancelButton />
                {type === 'create' && (
                    <SubmitButton
                        title={t('general.save_and_create_another')}
                        isLoading={loading || isPending}
                        onClick={() => setRoutingOnSuccess('reload')}
                    />
                )}
                <SubmitButton
                    title={t('general.save')}
                    isLoading={loading || isPending}
                />
            </div>
        </form>
    );
}
