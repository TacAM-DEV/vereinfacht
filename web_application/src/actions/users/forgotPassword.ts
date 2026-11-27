'use server';

import { AdminApi } from '@/services/admin-api';

export async function forgotPassword(email: string, lang: string) {
    // one instance per call: the locale must not be shared between requests
    const adminApi = new AdminApi();
    adminApi.setLocale(lang);

    if (!email) {
        return { success: false, message: 'Email is required.' };
    }

    try {
        const response = (await adminApi.forgotPassword({ email })) as {
            message?: string;
        };

        return {
            success: true,
            message: response.message,
        };
    } catch (error: any) {
        return {
            success: false,
            message: error.message,
        };
    }
}
