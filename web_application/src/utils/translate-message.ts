import type { useTranslations } from 'next-intl';

type Translate = ReturnType<typeof useTranslations>;

/**
 * Validation messages of the schemas are translation keys (e.g.
 * "error.validation.amount_not_zero"), messages of the API or Zod are
 * already texts. Translates keys and returns texts unchanged.
 */
export function translateMessage(t: Translate, message: string): string {
    // eslint-disable-next-line @typescript-eslint/no-explicit-any -- any key
    return t.has(message as any) ? t(message as any) : message;
}
