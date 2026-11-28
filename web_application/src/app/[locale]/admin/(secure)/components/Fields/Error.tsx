import { useTranslations } from 'next-intl';
import Text from '@/app/components/Text/Text';
import { translateMessage } from '@/utils/translate-message';

interface Props {
    error: string;
}

export default function Error({ error }: Props) {
    const t = useTranslations();

    return (
        <Text preset="error" className="pl-2" tag="span">
            {translateMessage(t, error)}
        </Text>
    );
}
