'use server';

import { ResourceName } from '@/resources/resource';
import { UpdateData } from '@/services/api-endpoints';
import type { SupportedLocale } from '@/i18n/routing';
import { singularize } from '@/utils/strings';
import { deserialize } from 'jsonapi-fractal';
import { ValidationError } from '@/services/json-api';
import { getAdminApiMethod } from './base/admin-api-method';

export async function update<T>(
    resourceName: ResourceName,
    id: string,
    data: Omit<UpdateData, 'id'>,
    locale?: SupportedLocale,
) {
    const endpointName = singularize(resourceName);
    const method = await getAdminApiMethod('update', endpointName, locale);

    try {
        const response = await method({ id, ...data });

        return deserialize<T>(response) as T;
    } catch (error) {
        // validation errors are shown at the form fields by the form action
        if (error instanceof ValidationError) {
            throw error;
        }

        throw new Error(String(error));
    }
}
