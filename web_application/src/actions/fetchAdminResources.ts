'use server';

import { ResourceName } from '@/resources/resource';
import { Query } from '@/services/api-endpoints';
import { singularize } from '@/utils/strings';
import { deserialize } from 'jsonapi-fractal';
import { unstable_rethrow } from 'next/navigation';
import { getAdminApiMethod } from './base/admin-api-method';

export async function getOne<T>(
    resourceName: ResourceName,
    id: string | number,
    query: Query,
    locale?: string,
) {
    const singularResourceName = singularize(resourceName);

    return getAny<T>(singularResourceName, id, query, locale);
}

export async function getAny<T>(
    endpointName: string,
    id: string | number | null,
    query: Query,
    locale?: string,
) {
    const method = await getAdminApiMethod('get', endpointName, locale);

    try {
        const response = await method(query, id);

        return [deserialize<T>(response) as T, response.meta];
    } catch (error) {
        // 401/403/404 are handled by AdminApi via redirect() / notFound(),
        // those control flow errors have to reach Next.js untouched.
        unstable_rethrow(error);

        console.error(
            `Error fetching ${endpointName}${id ? ` ${id}` : ''}.`,
            error,
        );

        // Rendered by the nearest error.tsx (error box in the club management).
        // Next.js hides this message in production builds and only passes a digest.
        throw new Error(
            `Failed to load ${endpointName}: ${
                error instanceof Error ? error.message : String(error)
            }`,
        );
    }
}
