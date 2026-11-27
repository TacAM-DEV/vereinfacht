/**
 * The API uses the user's default club unless the request names the club to
 * manage in this header (see api/app/Http/Middleware/ClubPermission.php).
 * The club management sends the club chosen in the session with every
 * authenticated request.
 */
export const CLUB_HEADER = 'X-Club-Id';

export function clubHeader(
    clubId?: string | number | null,
): Record<string, string> {
    if (clubId === undefined || clubId === null || clubId === '') {
        return {};
    }

    return { [CLUB_HEADER]: clubId.toString() };
}
