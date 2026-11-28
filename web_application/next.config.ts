import type { NextConfig } from 'next';
import createNextIntlPlugin from 'next-intl/plugin';

const withNextIntl = createNextIntlPlugin('./src/i18n/request.ts');

const nextConfig: NextConfig = {
    output: 'standalone',
    // The e2e container reaches the dev server via the docker hostname "tooling".
    // Only affects "next dev", which blocks other origins by default.
    allowedDevOrigins: ['tooling'],
    experimental: {
        serverActions: {
            // statement imports are sent through a server action, the import
            // schema allows files up to 5 MB (default limit: 1 MB)
            bodySizeLimit: '6mb',
        },
    },
    turbopack: {
        root: __dirname,
        rules: {
            '*.svg': {
                loaders: ['@svgr/webpack'],
                as: '*.js',
            },
        },
    },
    redirects: async () => {
        return [
            {
                source: '/',
                destination:
                    process.env.ADMIN_LOGIN_PATHNAME ?? '/admin/auth/login',
                permanent: true,
            },
            {
                source: '/login',
                destination:
                    process.env.ADMIN_LOGIN_PATHNAME ?? '/admin/auth/login',
                permanent: true,
            },
        ];
    },
};

export default withNextIntl(nextConfig);
