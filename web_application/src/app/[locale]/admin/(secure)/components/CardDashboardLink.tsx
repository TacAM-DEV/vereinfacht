import Card from '@/app/components/Card/Card';
import Text from '@/app/components/Text/Text';
import type { DashboardLinkResource } from '@/services/admin-api';
import { cn } from '@/utils/shadcn';
import IconEmail from '/public/svg/email.svg';
import IconLink from '/public/svg/globe.svg';
import IconPhone from '/public/svg/phone.svg';
import SignalLogo from '/public/svg/signal_logo.svg';
import Logo from '/public/svg/vereinfacht_signet.svg';

interface Props {
    link: DashboardLinkResource['attributes'];
    className?: string;
}

const icons = {
    link: IconLink,
    phone: IconPhone,
    email: IconEmail,
};

/**
 * A support button of the dashboard, configured in the admin console. The
 * "signal" icon is shown as the highlighted chat card, the others as a plain
 * card with icon, title and text.
 */
export default function CardDashboardLink({ link, className }: Props) {
    const { title, description, url, icon } = link;

    if (icon === 'signal') {
        return (
            <Card className={className}>
                <a
                    href={url}
                    target="_blank"
                    rel="noopener noreferrer"
                    className="text-white-solid relative z-0 flex h-full flex-col items-start justify-between bg-blue-500 p-4"
                >
                    <SignalLogo className="absolute -top-28 -right-24 z-[-1] h-80 w-80" />
                    <Logo className="mb-1 h-5 fill-current" />
                    <div>
                        <Text preset="headline" className="text-xl" tag="h3">
                            {title}
                        </Text>
                        {description && (
                            <Text preset="body-sm" className="opacity-90">
                                {description}
                            </Text>
                        )}
                    </div>
                </a>
            </Card>
        );
    }

    const Icon = icons[icon] ?? IconLink;

    return (
        <Card className={className}>
            <a
                href={url}
                target="_blank"
                rel="noopener noreferrer"
                className="flex h-full flex-col p-4"
            >
                <div className="relative w-full">
                    <Logo className="absolute top-0 left-0 mb-1 h-5 fill-current" />
                </div>
                <div className="flex flex-1 flex-col items-center justify-center text-center">
                    <Icon className={cn('mb-2 h-8 fill-blue-500')} />
                    <Text tag="h3">{title}</Text>
                    {description && (
                        <Text preset="headline" className="text-headline">
                            {description}
                        </Text>
                    )}
                </div>
            </a>
        </Card>
    );
}
