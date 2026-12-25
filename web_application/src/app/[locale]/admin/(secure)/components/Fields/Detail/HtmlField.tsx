import Empty from '@/app/components/Empty';
import Text from '@/app/components/Text/Text';

interface Props {
    value?: string;
}

export default function HtmlField({ value }: Props) {
    if (value === null || value === undefined || value === '') {
        return <Empty text={'–'} />;
    }

    return (
        // the value may contain paragraphs, which are not allowed inside a <p>
        <Text tag="div" preset="default" className="hyphens-auto">
            <span
                className="[&_a]:text-blue-500 [&_a]:underline"
                dangerouslySetInnerHTML={{
                    __html: value,
                }}
            />
        </Text>
    );
}
