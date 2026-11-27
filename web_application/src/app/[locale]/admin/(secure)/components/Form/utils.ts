import { ResourceName } from '@/resources/resource';

type Translate = ReturnType<typeof useTranslations>;
import { formatDateToInputValue } from '@/utils/dates';
import { FieldProps, generateInputFields } from '@/utils/form';
import { routing } from '@/i18n/routing';
import { useTranslations } from 'next-intl';
import { ZodObject } from 'zod';

// Help texts (e.g. for currency fields) come from the schema:
// `.meta({ description: 'resource.fields.currency.help' })`
export function applyDefaults(
    fields: FieldProps[],
    defaults: Record<string, any>,
) {
    return fields.map((field) => {
        const fieldIdAsString = field.id.toString();
        let defaultValue = defaults[fieldIdAsString];

        if (field.type === 'translation') {
            defaultValue = routing.locales.map((locale) => ({
                locale,
                value: defaults[fieldIdAsString]?.[locale],
            }));
        }

        if (
            field.type === 'date' &&
            defaultValue !== null &&
            defaultValue !== ''
        ) {
            defaultValue = formatDateToInputValue(new Date(defaultValue));
        }

        return {
            ...field,
            defaultValue,
        };
    });
}

export function getEditFields(
    schema: ZodObject<any>,
    resourceName: ResourceName,
    defaults: object,
    t: Translate,
) {
    const generatedFields = generateInputFields(schema, resourceName, t);

    return applyDefaults(generatedFields, defaults);
}
