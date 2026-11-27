'use server';

import type { ActionState } from '@/types/form-actions';
import { ZodObject } from 'zod';
import { routing } from '@/i18n/routing';
import { mapJsonApiErrors } from '@/lib/api/utils';
import { getZodErrorMap } from '@/lib/zod-error-map';
import { ValidationError } from '@/services/json-api';

function getFormData(schema: ZodObject, formData: FormData) {
    const result: { [key: string]: string | object } = {};

    for (const key in schema.shape) {
        const data = formData.getAll(key);

        if (data.length === 1) {
            result[key] = data[0];
            continue;
        }

        // should probably be a false boolean value
        if (data.length === 0) {
            result[key] = 'false';
            continue;
        }

        // assuming only translation fields use multiple values with same key
        result[key] = getTranslationFieldData(data);
    }

    return result;
}

function getTranslationFieldData(data: FormDataEntryValue[]) {
    return routing.locales.reduce(
        (object, key, index) => ({ ...object, [key]: data[index] }),
        {},
    );
}

export async function validateAndRunAction(
    schema: ZodObject,
    formData: FormData,
    action: (data: object) => void,
    onSuccess?: () => void,
): Promise<ActionState> {
    const validatedFields = schema.safeParse(getFormData(schema, formData), {
        error: await getZodErrorMap(),
    });

    if (!validatedFields.success) {
        return {
            message: 'error.validation.general',
            errors: validatedFields.error.flatten().fieldErrors,
        };
    }

    const data = validatedFields.data;

    try {
        await action(data);
    } catch (error) {
        // show validation errors of the API at the fields instead of the
        // error page, e.g. a URL the frontend check accepts but the API not
        if (error instanceof ValidationError) {
            return {
                message: 'error.validation.general',
                errors: mapJsonApiErrors(error),
            };
        }

        throw error;
    }

    if (onSuccess) {
        onSuccess();
    }

    return {
        message: 'success',
    };
}
