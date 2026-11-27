import CredentialsProvider from 'next-auth/providers/credentials';
import type {
    GetServerSidePropsContext,
    NextApiRequest,
    NextApiResponse,
} from 'next';
import type { NextAuthOptions } from 'next-auth';
import { getServerSession } from 'next-auth';
import { AdminApi } from '@/services/admin-api';
import { JsonApiUser } from '@/types/jsonapi-models';
import { cookies } from 'next/headers';

export const authOptions = {
    providers: [
        CredentialsProvider({
            name: 'Credentials',
            credentials: {
                email: {
                    type: 'email',
                },
                password: { type: 'password' },
                // UI language, so the API returns translated login errors
                locale: { type: 'text' },
            },

            async authorize(credentials) {
                const data = {
                    email: credentials?.email,
                    password: credentials?.password,
                };

                try {
                    const api = new AdminApi();

                    if (credentials?.locale) {
                        api.setLocale(credentials.locale);
                    }

                    const response = api.login(data);

                    return response;
                } catch (error: any) {
                    throw new Error(error);
                }
            },
        }),
    ],
    callbacks: {
        async jwt({ token, user, trigger, session }) {
            if (user) {
                token.accessToken = user.meta.token;
                token.club_id = user.meta.club_id;
                token.user = user.data;
            }

            // club switcher: useSession().update({ club_id }) – only clubs
            // the API lists as managed by the user are accepted
            if (trigger === 'update' && session?.club_id) {
                const clubId = session.club_id.toString();
                const { data: clubs } = await new AdminApi(
                    token.accessToken as string,
                ).getManagedClubs();

                if (clubs.some((club) => club.id === clubId)) {
                    token.club_id = clubId;
                }
            }

            return token;
        },
        async session({ session, token }) {
            session.accessToken = token.accessToken as string;
            session.user = token.user as JsonApiUser['data'];
            session.club_id = (token.club_id as number).toString();

            return session;
        },
    },
    events: {
        async signOut(message) {
            // deleting the auth token in the api when logout event was triggered
            try {
                if (typeof message.token.accessToken === 'string') {
                    await new AdminApi(message.token.accessToken).logout();
                } else {
                    throw new Error('Access token is not a string.');
                }

                const cookieNames = [
                    'next-auth.session-token',
                    'next-auth.callback-url',
                    'next-auth.csrf-token',
                ];
                const cookieStore = await cookies();

                cookieNames.forEach((cookieName) => {
                    cookieStore.delete(cookieName);

                    cookieStore.set(cookieName, '', {
                        expires: new Date(Date.now()),
                        httpOnly: true,
                        sameSite: 'none',
                    });
                });

                return;
            } catch (error: any) {
                throw new Error(error);
            }
        },
    },
    pages: {
        signIn: '/admin/auth/login',
    },
} satisfies NextAuthOptions;

export function auth(
    ...args:
        | [GetServerSidePropsContext['req'], GetServerSidePropsContext['res']]
        | [NextApiRequest, NextApiResponse]
        | []
) {
    return getServerSession(...args, authOptions);
}
