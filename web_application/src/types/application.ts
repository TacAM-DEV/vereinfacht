/**
 * A validation error of a membership application, returned by the
 * create-membership route (HTTP 422) and shown on the summary step.
 */
export type ApplicationValidationError = {
    /** Field name as used by the API, e.g. "email" or "paymentPeriod". */
    field: string | null;
    /** Already translated message from the API. */
    detail: string;
} & (
    | { scope: 'membership' }
    | {
          scope: 'member';
          /** Index of the person in the application (0 = first person). */
          memberIndex: number;
      }
);
