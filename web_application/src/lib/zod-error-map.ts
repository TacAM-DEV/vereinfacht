import { getLocale, getTranslations } from 'next-intl/server';
import { z } from 'zod';

const zodLocales: Record<string, () => { localeError: z.core.$ZodErrorMap }> = {
    de: z.locales.de,
    en: z.locales.en,
};

/**
 * Error messages of Zod in the current UI language, passed per parse call
 * (`schema.parse(data, { error: await getZodErrorMap() })`) instead of a
 * global `z.config()`, which would be shared by concurrent requests.
 *
 * Missing values and string lengths get own messages ("This field is
 * required.", "Please enter at least 2 characters.") instead of the
 * technical ones of Zod ("Invalid input: expected string, received
 * undefined"), everything else the translation of Zod.
 */
export async function getZodErrorMap(): Promise<z.core.$ZodErrorMap> {
    const locale = await getLocale();
    const t = await getTranslations();
    const { localeError } = (zodLocales[locale] ?? z.locales.en)();

    return (issue) => {
        const isMissing =
            issue.input === undefined ||
            issue.input === null ||
            issue.input === '';

        if (
            isMissing &&
            (issue.code === 'invalid_type' ||
                (issue.code === 'too_small' && issue.minimum === 1))
        ) {
            return t('error.validation.required');
        }

        if (issue.code === 'too_small' && issue.origin === 'string') {
            return t('error.validation.min_length', {
                min: Number(issue.minimum),
            });
        }

        if (issue.code === 'too_big' && issue.origin === 'string') {
            return t('error.validation.max_length', {
                max: Number(issue.maximum),
            });
        }

        return localeError(issue);
    };
}
