import { getLocale, getTranslations } from 'next-intl/server';
import { createServerClient } from '@/lib/api/server-client';
import { getZodErrorMap } from '@/lib/zod-error-map';
import { mockHasPermission } from '@/lib/permissions';
import { auth } from '@/utils/auth';
import { prepareQuery } from '@/utils/query-params';
import { notFound, redirect, unstable_rethrow } from 'next/navigation';
import { z } from 'zod';

// Types for permission actions and resources
type PermissionAction = 'view' | 'create' | 'update' | 'delete';
type PermissionResource = string;

// Generic API response type
interface ApiResponse<T = unknown> {
    data?: T;
    error?: unknown;
    response?: {
        status: number;
    };
}

interface JsonApiError {
    detail?: string;
    title?: string;
    source?: {
        pointer?: string;
    };
}

/**
 * Thrown for validation errors (HTTP 422) returned by the API, so that form
 * actions can show them at the matching fields.
 */
export class ApiValidationError extends Error {
    constructor(public readonly errors: Record<string, string[]>) {
        super('API validation failed');
        this.name = 'ApiValidationError';
    }
}

/**
 * Thrown when the API rate limit is exceeded (HTTP 429), so that the actions
 * can show a "please wait" message instead of an unknown error.
 */
export class ApiRateLimitError extends Error {
    constructor() {
        super('API rate limit exceeded');
        this.name = 'ApiRateLimitError';
    }
}

/**
 * Maps JSON:API errors to form field errors, e.g. the pointer
 * "/data/attributes/iban" to the field "iban". Errors without a pointer are
 * collected under "general".
 */
export function mapJsonApiErrors(error: unknown): Record<string, string[]> {
    const errors = (error as { errors?: JsonApiError[] } | null)?.errors ?? [];

    return errors.reduce(
        (acc, item) => {
            const field =
                item.source?.pointer?.split('/').filter(Boolean).pop() ??
                'general';
            const message = item.detail ?? item.title ?? 'Invalid value.';

            acc[field] = [...(acc[field] ?? []), message];

            return acc;
        },
        {} as Record<string, string[]>,
    );
}

/**
 * Creates an authenticated server client after checking session
 */
export async function createAuthenticatedClient() {
    const session = await auth();

    if (!session?.accessToken) {
        redirect('/admin/auth/login');
    }

    return {
        client: createServerClient(
            session.accessToken,
            await getLocale(),
            session.club_id,
        ),
        session,
    };
}

/**
 * Handles API response errors consistently with enhanced error information
 */
export function handleApiResponse<T>(
    response: ApiResponse<T>,
    errorMessage: string,
): T {
    if (response.error) {
        console.error('API Error:', response.error);

        // Handle specific HTTP status codes
        if (response.response?.status === 404) {
            notFound();
        }

        if (response.response?.status === 403) {
            const error = new Error(
                'You do not have permission to perform this action',
            ) as Error & { digest?: string };
            error.digest = crypto.randomUUID();
            throw error;
        }

        if (response.response?.status === 422) {
            throw new ApiValidationError(mapJsonApiErrors(response.error));
        }

        if (response.response?.status === 429) {
            throw new ApiRateLimitError();
        }

        if (response.response?.status && response.response.status >= 500) {
            const error = new Error(
                'Server error - please try again later',
            ) as Error & { digest?: string };
            error.digest = crypto.randomUUID();
            throw error;
        }

        // Create descriptive error with digest for tracking
        const error = new Error(errorMessage) as Error & { digest?: string };
        error.digest = crypto.randomUUID();

        // Add response details to error message for debugging
        if (process.env.NODE_ENV === 'development') {
            error.message += ` (${JSON.stringify(response.error)})`;
        }

        throw error;
    }

    return response.data as T;
}

/**
 * Generic wrapper for authenticated server actions with permission checking
 */
export function createAuthenticatedAction<TInput, TOutput>(
    action: PermissionAction,
    resource: PermissionResource,
    schema: z.ZodType<TInput>,
    handler: (
        params: TInput,
        client: ReturnType<typeof createServerClient>,
    ) => Promise<TOutput>,
) {
    return async (params: TInput): Promise<TOutput> => {
        // Validate input
        const validatedParams = schema.parse(params, {
            error: await getZodErrorMap(),
        });

        // Get authenticated client and session
        const { client, session } = await createAuthenticatedClient();

        // Check permissions
        if (!mockHasPermission(session, action, resource)) {
            throw new Error(
                `Insufficient permissions to ${action} ${resource}`,
            );
        }

        try {
            return await handler(validatedParams, client);
        } catch (error) {
            // Let Next.js control flow errors (notFound(), redirect(), ...) pass,
            // otherwise e.g. a 404 ends up as "unknown error" instead of the not found page.
            unstable_rethrow(error);

            if (error instanceof ApiValidationError) {
                throw error;
            }

            console.error(`Error ${action}ing ${resource}.`, error);

            const t = await getTranslations();

            throw new Error(
                t(
                    error instanceof ApiRateLimitError
                        ? 'error.too_many_requests'
                        : 'error.unknown',
                ),
            );
        }
    };
}

/**
 * Wrapper for actions with optional parameters (like list actions)
 */
export function createAuthenticatedActionWithOptionalParams<TInput, TOutput>(
    action: PermissionAction,
    resource: PermissionResource,
    schema: z.ZodType<TInput>,
    handler: (
        query: Record<string, string | number | string[]>,
        client: ReturnType<typeof createServerClient>,
    ) => Promise<TOutput>,
) {
    return async (params: TInput = {} as TInput): Promise<TOutput> => {
        // Validate input
        const validatedParams = schema.parse(params, {
            error: await getZodErrorMap(),
        });

        // Get authenticated client and session
        const { client, session } = await createAuthenticatedClient();

        // Check permissions
        if (!mockHasPermission(session, action, resource)) {
            throw new Error(
                `Insufficient permissions to ${action} ${resource}`,
            );
        }

        // Prepare query
        const preparedQuery = prepareQuery(validatedParams);

        try {
            return await handler(preparedQuery, client);
        } catch (error) {
            // Let Next.js control flow errors (notFound(), redirect(), ...) pass,
            // otherwise e.g. a 404 ends up as "unknown error" instead of the not found page.
            unstable_rethrow(error);

            console.error(`Error ${action}ing ${resource}.`, error);

            const t = await getTranslations();

            throw new Error(
                t(
                    error instanceof ApiRateLimitError
                        ? 'error.too_many_requests'
                        : 'error.unknown',
                ),
            );
        }
    };
}

/**
 * Simplified wrapper for actions that don't need complex error handling
 */
export function createSimpleAuthenticatedAction<TOutput>(
    action: PermissionAction,
    resource: PermissionResource,
    handler: (
        client: ReturnType<typeof createServerClient>,
    ) => Promise<TOutput>,
) {
    return async (): Promise<TOutput> => {
        // Get authenticated client and session
        const { client, session } = await createAuthenticatedClient();

        // Check permissions
        if (!mockHasPermission(session, action, resource)) {
            throw new Error(
                `Insufficient permissions to ${action} ${resource}`,
            );
        }

        try {
            return await handler(client);
        } catch (error) {
            // Let Next.js control flow errors (notFound(), redirect(), ...) pass,
            // otherwise e.g. a 404 ends up as "unknown error" instead of the not found page.
            unstable_rethrow(error);

            console.error(`Error ${action}ing ${resource}.`, error);

            const t = await getTranslations();

            throw new Error(
                t(
                    error instanceof ApiRateLimitError
                        ? 'error.too_many_requests'
                        : 'error.unknown',
                ),
            );
        }
    };
}
