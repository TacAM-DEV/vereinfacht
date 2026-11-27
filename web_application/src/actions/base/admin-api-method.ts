import 'server-only';

import { AdminApi } from '@/services/admin-api';
import { auth } from '@/utils/auth';
import { getLocale } from 'next-intl/server';
import { redirect } from 'next/navigation';

/**
 * Shared setup of the generic admin resource actions (fetchAdminResources,
 * updateAdminResources): checks the session and resolves the AdminApi method
 * by name, e.g. "get" + "club" → getClub.
 *
 * Deliberately not a 'use server' module – it must not be callable as a
 * server action from the client.
 */
export async function getAdminApiMethod(
    action: 'get' | 'update',
    endpointName: string,
    locale?: string,
    // eslint-disable-next-line @typescript-eslint/no-explicit-any
): Promise<(...args: any[]) => Promise<any>> {
    const session = await auth();

    if (!session || !session.accessToken) {
        return redirect('/login');
    }

    const api = new AdminApi(session.accessToken, session.club_id);

    // UI language by default, the API returns its messages in this language
    api.setLocale(locale ?? (await getLocale()));

    const methodIndex = `${action}${endpointName
        .charAt(0)
        .toUpperCase()}${endpointName.slice(1)}`;

    const method =
        // @ts-expect-error: not ideal, but I wanted to keep this dynamic without refactoring too much
        api[methodIndex]?.bind(api);

    if (!method) {
        throw new Error(`No API method named ${methodIndex} found.`);
    }

    return method;
}
