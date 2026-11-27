'use client';

import { useState } from 'react';
import { useTranslations } from 'next-intl';
import HelpText from '@/app/components/HelpText';
import InputLabel from '@/app/components/Input/InputLabel';
import TextInput from '@/app/components/Input/TextInput';
import { FieldProps } from '@/utils/form';
import { routing, type SupportedLocale } from '@/i18n/routing';

export interface TranslationValue {
    locale: SupportedLocale;
    value: string;
}

interface Props extends Omit<FieldProps, 'defaultValue'> {
    defaultValue: TranslationValue[];
}

export default function TranslationField({
    id,
    label,
    defaultValue,
    required,
    ...props
}: Props) {
    const t = useTranslations();
    const [values, setValues] = useState<Record<string, string>>(() =>
        Object.fromEntries(
            routing.locales.map((locale) => [
                locale,
                defaultValue?.find((item) => item.locale === locale)?.value ??
                    '',
            ]),
        ),
    );

    // a required translation needs at least one language (like the API's
    // TranslationTitleRule): all inputs are required until one is filled
    const noLanguageFilled = Object.values(values).every(
        (value) => value.trim() === '',
    );

    return (
        <fieldset
            name={id}
            className="relative flex flex-col gap-2 rounded-lg border border-slate-200 p-4"
        >
            <InputLabel
                forInput={id}
                value={label}
                className="absolute -top-[0.6rem] left-2 bg-white px-2"
                required={required}
            />
            {routing.locales.map((locale) => (
                <TextInput
                    key={`${id}[${locale}]`}
                    {...props}
                    id={`${id}-${locale}`}
                    defaultValue={values[locale]}
                    onChange={(event) =>
                        setValues((current) => ({
                            ...current,
                            [locale]: event.target.value,
                        }))
                    }
                    required={Boolean(required) && noLanguageFilled}
                    minLength={2}
                    label={`${locale}`}
                />
            ))}
            {required && (
                <HelpText text={t('general.translation.at_least_one')} />
            )}
        </fieldset>
    );
}
