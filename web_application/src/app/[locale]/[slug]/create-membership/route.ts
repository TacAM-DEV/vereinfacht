import { FormMember } from '@/hooks/application/ApplicationProvider';
import { clubApi, MembershipApplicationError } from '@/services/club-api';
import { ApplicationValidationError } from '@/types/application';
import { Membership } from '@/types/models';
import { NextRequest, NextResponse } from 'next/server';

/**
 * Turns the Laravel validation errors of the public application endpoint
 * ("membership.bankIban", "members.1.email", "members.0.divisions.2.id", …)
 * into errors tagged with the part of the application they belong to, so the
 * summary step can show where to fix them.
 */
function toApplicationErrors(
    errors: Record<string, string[]>,
): ApplicationValidationError[] {
    return Object.entries(errors).flatMap(
        ([key, messages]): ApplicationValidationError[] => {
            const member = key.match(/^members\.(\d+)\.([^.]+)/);

            if (member) {
                return messages.map((detail) => ({
                    scope: 'member' as const,
                    memberIndex: Number(member[1]),
                    field: member[2],
                    detail,
                }));
            }

            const field = key.match(/^membership\.([^.]+)/)?.[1] ?? key;

            return messages.map((detail) => ({
                scope: 'membership' as const,
                field,
                detail,
            }));
        },
    );
}

export async function POST(
    request: NextRequest,
    { params }: { params: Promise<{ locale: string; slug: string }> },
) {
    const { locale, slug } = await params;
    const data = await request.json();
    const members: FormMember[] = data.application.members;
    const membership: Membership = data.application.membership;
    const honeypot: string = data.honeypot ?? '';

    try {
        // The API creates everything in one transaction, so a failed
        // application leaves nothing behind. The honeypot is forwarded, so the
        // API silently drops spam applications.
        await clubApi.applyForMembership(slug, locale, {
            membership,
            members,
            honeypot,
        });

        return NextResponse.json('');
    } catch (error) {
        if (
            error instanceof MembershipApplicationError &&
            error.status === 422
        ) {
            return NextResponse.json(
                { errors: toApplicationErrors(error.errors) },
                { status: 422 },
            );
        }

        console.error('Membership application failed', error);

        return NextResponse.error();
    }
}
