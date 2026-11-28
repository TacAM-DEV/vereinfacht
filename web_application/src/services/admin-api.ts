import { User } from 'next-auth';
import { notFound } from 'next/navigation';
import { getLocale } from 'next-intl/server';
import { redirect } from '@/i18n/navigation';
import { ApiForbiddenError, translatedError } from '@/lib/api/errors';
import { ApiEndpoints } from './api-endpoints';

export type DashboardLinkIcon = 'link' | 'phone' | 'email' | 'signal';

export interface DashboardLinkResource {
    id: string;
    type: 'dashboard-links';
    attributes: {
        title: string;
        description: string | null;
        url: string;
        icon: DashboardLinkIcon;
        sort: number;
    };
}

export interface ManagedClub {
    id: string;
    title: string;
    current: boolean;
}

export class AdminApi extends ApiEndpoints {
    constructor(bearerToken?: string, clubId?: string | number) {
        super(bearerToken, clubId);
    }

    /**
     * Support buttons of the dashboard, managed in the admin console and the
     * same for all clubs. Cached for a minute, so changes show up quickly.
     */
    async getDashboardLinks() {
        return (await this.request({
            method: 'GET',
            path: 'dashboard-links',
            revalidate: 60,
            tags: ['dashboard-links'],
        })) as { data: DashboardLinkResource[] };
    }

    /** The clubs the user can manage (club admin role), for the club switcher. */
    async getManagedClubs() {
        return (await this.request({
            method: 'GET',
            path: 'managed-clubs',
            revalidate: 0,
        })) as { data: ManagedClub[] };
    }

    protected async handleError(response: Response) {
        // not logged in (anymore): to the login page in the current language
        if (response.status === 401) {
            return redirect({
                href: '/admin/auth/login',
                locale: await getLocale(),
            });
        }

        // logged in, but not allowed: error page with a translated message
        if (response.status === 403) {
            throw await translatedError(new ApiForbiddenError());
        }

        if (response.status === 404) {
            return notFound();
        }

        return await super.handleError(response);
    }

    async login(data: { email?: string; password?: string }) {
        return await this.post<User>('users/login', data, {
            Authorization: '', // explicitly do not use any token for login requests
        });
    }

    async logout() {
        return await this.post<User>('users/logout', {});
    }

    async forgotPassword(data: { email: string }) {
        return await this.post<{ message: string }>(
            'users/forgot-password',
            data,
            {
                Authorization: '',
            },
        );
    }

    async resetPassword(data: {
        token: string;
        email: string;
        password: string;
        password_confirmation: string;
    }) {
        return await this.post<{ message: string }>(
            'users/reset-password',
            data,
            {
                Authorization: '',
            },
        );
    }
}
