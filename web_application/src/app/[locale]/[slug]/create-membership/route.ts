import { FormMember } from '@/hooks/application/ApplicationProvider';
import { ClubApi } from '@/services/club-api';
import { ValidationError } from '@/services/json-api';
import { ApplicationValidationError } from '@/types/application';
import { Membership } from '@/types/models';
import { NextRequest, NextResponse } from 'next/server';

interface MemberIdentifier {
    id: string;
}
interface ClubIdentifier {
    id: string;
}

interface MembershipIdentifier {
    id: string;
}

type ErrorScope =
    { scope: 'membership' } | { scope: 'member'; memberIndex: number };

/**
 * Validation errors of one API request, tagged with the part of the
 * application they belong to, so the form can show where to fix them.
 */
class ApplicationValidationFailed extends Error {
    constructor(public readonly errors: ApplicationValidationError[]) {
        super('Membership application validation failed');
    }
}

/**
 * "/data/attributes/email" -> "email",
 * "/data/relationships/paymentPeriod/data/id" -> "paymentPeriod"
 */
function fieldFromPointer(pointer?: string): string | null {
    const match = pointer?.match(
        /^\/data\/(?:attributes|relationships)\/([^/]+)/,
    );

    return match?.[1] ?? null;
}

async function withErrorScope<T>(
    scope: ErrorScope,
    request: () => Promise<T>,
): Promise<T> {
    try {
        return await request();
    } catch (error) {
        if (error instanceof ValidationError) {
            throw new ApplicationValidationFailed(
                error.errors.map((item) => ({
                    ...scope,
                    field: fieldFromPointer(item.source?.pointer),
                    detail: item.detail,
                })),
            );
        }

        throw error;
    }
}

async function createMember(
    api: ClubApi,
    member: FormMember,
    membershipId: MembershipIdentifier,
    clubId: ClubIdentifier,
): Promise<MemberIdentifier> {
    const memberRequest = {
        ...member,
        status: 'inactive' as const,
        club: clubId,
        membership: membershipId,
    };
    const createMemberResponse = await api.createMember(memberRequest as any);

    if (!createMemberResponse.data.id) {
        return Promise.reject('Could not create member');
    }

    return Promise.resolve({
        id: createMemberResponse.data.id,
    });
}

async function createMembership(
    api: ClubApi,
    membership: Membership,
    clubId: ClubIdentifier,
): Promise<MembershipIdentifier> {
    const membershipRequest = {
        ...membership,
        club: clubId,
    };

    const createMembershipResponse =
        await api.createMembership(membershipRequest);

    if (!createMembershipResponse.data.id) {
        return Promise.reject('Could not create membership');
    }

    return Promise.resolve({
        id: createMembershipResponse.data.id,
    });
}

async function setOwner(
    api: ClubApi,
    membershipId: MembershipIdentifier,
    ownerId: MemberIdentifier,
) {
    const membershipRequest = {
        ...membershipId,
        owner: ownerId,
    };

    return await api.updateMembership(membershipRequest);
}

async function applyMembership(
    api: ClubApi,
    membershipId: MembershipIdentifier,
) {
    const membershipRequest = {
        ...membershipId,
    };

    return await api.applyMembership(membershipRequest);
}

/**
 * Throws if any member could not be created. Validation errors of all members
 * are combined into one error, any other error is thrown as it is.
 */
function throwFirstFailure(results: PromiseSettledResult<unknown>[]) {
    const reasons = results.flatMap((result) =>
        result.status === 'rejected' ? [result.reason] : [],
    );

    if (reasons.length === 0) {
        return;
    }

    const otherError = reasons.find(
        (reason) => !(reason instanceof ApplicationValidationFailed),
    );

    if (otherError) {
        throw otherError;
    }

    throw new ApplicationValidationFailed(
        reasons.flatMap((reason: ApplicationValidationFailed) => reason.errors),
    );
}

/**
 * Removes the members and the membership created by a failed application.
 * Members first, since deleting the membership does not delete its members.
 * A failing rollback is only logged, so the applicant still gets the original
 * error.
 */
async function rollback(
    api: ClubApi,
    created: { membershipId?: string; memberIds: string[] },
) {
    try {
        await Promise.all(created.memberIds.map((id) => api.deleteMember(id)));

        if (created.membershipId) {
            await api.deleteMembership(created.membershipId);
        }
    } catch (error) {
        console.error(
            'Rollback of failed membership application failed, data may be left behind.',
            created,
            error,
        );
    }
}

export async function POST(
    request: NextRequest,
    { params }: { params: Promise<{ locale: string }> },
) {
    const { locale } = await params;
    const data = await request.json();
    const clubId: ClubIdentifier = { id: data.clubId };
    const members: FormMember[] = data.application.members;
    const membership: Membership = data.application.membership;

    // One instance per request, so the API answers (incl. validation messages)
    // in the applicant's language without affecting other requests.
    const api = new ClubApi();
    api.setLocale(locale);

    // Everything created in this request, so it can be removed again if a later
    // step fails. Otherwise a failed application leaves a membership without
    // members behind, and submitting again creates duplicates.
    const created: { membershipId?: string; memberIds: string[] } = {
        memberIds: [],
    };

    try {
        const membershipId = await withErrorScope({ scope: 'membership' }, () =>
            createMembership(api, membership, clubId),
        );
        created.membershipId = membershipId.id;

        // allSettled: create all members, so the errors of every person are
        // returned at once and every created member is known for the rollback.
        const memberResults = await Promise.allSettled(
            members.map((member, memberIndex) =>
                withErrorScope({ scope: 'member', memberIndex }, () =>
                    createMember(api, member, membershipId, clubId),
                ),
            ),
        );
        const createdMemberIds = memberResults.flatMap((result) =>
            result.status === 'fulfilled' ? [result.value] : [],
        );
        created.memberIds = createdMemberIds.map((member) => member.id);
        throwFirstFailure(memberResults);

        await withErrorScope({ scope: 'membership' }, () =>
            setOwner(api, membershipId, createdMemberIds[0]),
        );

        await withErrorScope({ scope: 'membership' }, () =>
            applyMembership(api, membershipId),
        );

        return NextResponse.json('');
    } catch (error) {
        await rollback(api, created);

        if (error instanceof ApplicationValidationFailed) {
            return NextResponse.json({ errors: error.errors }, { status: 422 });
        }

        console.error('Creating membership application failed.', error);

        return NextResponse.error();
    }
}
