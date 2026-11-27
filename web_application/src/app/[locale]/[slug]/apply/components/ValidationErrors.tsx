'use client';

import { useTranslations } from 'next-intl';
import { useEffect, useRef } from 'react';
import Edit from '@/app/components/Button/Edit';
import Text from '@/app/components/Text/Text';
import { FormMember } from '@/hooks/application/ApplicationProvider';
import { ApplicationValidationError } from '@/types/application';

interface Props {
    errors: ApplicationValidationError[];
    members: FormMember[];
    /** Tab to fix an error in, or null if it can be fixed on the summary itself. */
    getTabForError: (error: ApplicationValidationError) => number | null;
    goToTab: (index: number) => void;
}

/**
 * Lists the validation errors the API returned for the application, each with
 * the person / part it belongs to and a link to the step where it can be fixed.
 */
export default function ValidationErrors({
    errors,
    members,
    getTabForError,
    goToTab,
}: Props) {
    const t = useTranslations();
    const ref = useRef<HTMLDivElement>(null);

    useEffect(() => {
        ref.current?.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }, [errors]);

    function contextLabel(error: ApplicationValidationError) {
        if (error.scope === 'member') {
            const member = members[error.memberIndex];
            const name = [member?.firstName, member?.lastName]
                .filter(Boolean)
                .join(' ');
            const person = t('application.headline_person', {
                count: error.memberIndex + 1,
            });

            return name ? `${person} (${name})` : person;
        }

        return t('application.summary.label.your_membership');
    }

    return (
        <div
            ref={ref}
            role="alert"
            className="mx-auto mb-8 max-w-4xl px-6"
            data-cy="application-validation-errors"
        >
            <div className="rounded-lg border border-red-500 bg-red-200 p-5 text-red-500">
                <Text className="font-semibold">
                    {t('application.validation_errors.headline')}
                </Text>
                <Text>{t('application.validation_errors.description')}</Text>
                <ul className="mt-4 space-y-3">
                    {errors.map((error, index) => {
                        const tab = getTabForError(error);

                        return (
                            <li
                                key={index}
                                className="flex flex-wrap items-center justify-between gap-x-4 gap-y-1"
                            >
                                <Text>
                                    <span className="font-semibold">
                                        {contextLabel(error)}:
                                    </span>{' '}
                                    {error.detail}
                                </Text>
                                {tab !== null && (
                                    <Edit onClick={() => goToTab(tab)} />
                                )}
                            </li>
                        );
                    })}
                </ul>
            </div>
        </div>
    );
}
