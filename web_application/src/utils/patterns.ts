/**
 * IBAN as typed by users: allows the common printed form with spaces
 * (e.g. "DE89 3704 0044 0532 0130 00"). Used for the HTML `pattern` attribute.
 */
export const ibanPattern =
    /[A-Z]{2}[0-9]{2} ?[A-Z0-9 ]{4}[0-9 ]{7}([A-Z0-9 ]?){0,16}/;

/**
 * IBAN after normalization (no whitespace, upper case). Matches the format
 * the API accepts.
 */
export const normalizedIbanPattern =
    /^[A-Z]{2}[0-9]{2}[A-Z0-9]{4}[0-9]{7}([A-Z0-9]?){0,16}$/;

/**
 * Removes all whitespace from an IBAN and converts it to upper case.
 */
export function normalizeIban(iban: string): string {
    return iban.replace(/\s+/g, '').toUpperCase();
}
