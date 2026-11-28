'use server';

import type { FormActionState } from '@/types/form-actions';
import { clubHeader } from '@/utils/club-header';
import { importStatementsSchema } from './import.schema';
import { redirect } from 'next/navigation';
import { auth } from '@/utils/auth';
import { ZodError } from 'zod';
import { handleZodError } from '../base/create';
import { getZodErrorMap } from '@/lib/zod-error-map';

export async function importStatementsFormAction(
    financeAccountId: string,
    _previousState: FormActionState,
    formData: FormData,
) {
    const session = await auth();

    if (!session?.accessToken) {
        redirect('/admin/auth/login');
    }

    try {
        // throws a ZodError (shown at the file field, see catch) for a
        // missing, too large or unsupported file
        importStatementsSchema.parse(
            { ...Object.fromEntries(formData.entries()), financeAccountId },
            { error: await getZodErrorMap() },
        );

        const file = formData.get('file') as File;

        const arrayBuffer = await file.arrayBuffer();
        const blob = new Blob([arrayBuffer], { type: file.type });

        const forwardData = new FormData();
        forwardData.append('file', blob, file.name);
        forwardData.append('financeAccountId', financeAccountId);

        // using openapi-fetch lead to issues with parsing the multipart form data correctly
        // so we are using fetch() directly here
        const response = await fetch(
            `${(process.env.API_DOMAIN || '') + (process.env.API_PATH || '')}/import/statements`,
            {
                method: 'POST',
                body: forwardData,
                headers: {
                    Authorization: `Bearer ${session.accessToken}`,
                    ...clubHeader(session.club_id),
                    Accept: 'application/vnd.api+json',
                },
            },
        );

        const responseData = await response.json();

        if (response.status !== 201) {
            return {
                success: false,
                errors: responseData.errors,
            };
        }

        return {
            success: true,
            ...responseData,
        };
    } catch (error) {
        if (error instanceof ZodError) {
            return handleZodError(error);
        }

        throw error;
    }
}
