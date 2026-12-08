'use server';

import { ApiValidationError } from '@/lib/api/utils';
import type { FormActionState } from '@/types/form-actions';
import { auth } from '@/utils/auth';
import { redirect } from 'next/navigation';
import { ZodError } from 'zod';
import { handleZodError } from './create';

export default async function deleteFormAction<K>(
    _previousState: FormActionState,
    action: (payload: K) => Promise<any>,
    params: { id: string },
): Promise<FormActionState> {
    const session = await auth();

    if (!session?.accessToken) {
        redirect('/admin/auth/login');
    }

    try {
        await action(params as K);

        return {
            success: true,
        };
    } catch (error) {
        if (error instanceof ZodError) {
            return handleZodError(error);
        }

        // e.g. the API refuses to delete a member that owns a membership
        if (error instanceof ApiValidationError) {
            return { success: false, errors: error.errors };
        }

        throw error;
    }
}
