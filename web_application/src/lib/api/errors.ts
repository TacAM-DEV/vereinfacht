import { getTranslations } from 'next-intl/server';

// Errors of API requests with a message for the error page. Kept apart from
// lib/api/utils, which imports the API services (circular import).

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

/** The API denied the action (HTTP 403). */
export class ApiForbiddenError extends Error {
    constructor() {
        super('API forbidden');
        this.name = 'ApiForbiddenError';
    }
}

/** The API failed (HTTP 5xx). */
export class ApiServerError extends Error {
    constructor() {
        super('API server error');
        this.name = 'ApiServerError';
    }
}

/**
 * An error with a message in the UI language for the error page: known API
 * errors get a specific message, everything else "unknown error".
 */
export async function translatedError(error: unknown): Promise<Error> {
    const t = await getTranslations();
    const key =
        error instanceof ApiRateLimitError
            ? 'error.too_many_requests'
            : error instanceof ApiForbiddenError
              ? 'error.forbidden'
              : error instanceof ApiServerError
                ? 'error.server'
                : 'error.unknown';

    return new Error(t(key));
}
