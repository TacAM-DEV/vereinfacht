import { useTranslations } from 'next-intl';
import {
    DropdownMenu,
    DropdownMenuCheckboxItem,
    DropdownMenuContent,
    DropdownMenuTrigger,
} from '@/app/components/DropdownMenu';
import { Button } from '@/app/components/ui/button';
import { ListFilter } from 'lucide-react';
import { SingleParserBuilder, useQueryState } from 'nuqs';
import { paginationSearchParamParser } from '@/utils/search-params';
import { Badge } from '../ui/badge';
interface Props {
    parser: SingleParserBuilder<any[]>;
    paramKey: string;
    options: readonly string[];
    translationKey: string;
}

export function HeaderOptionFilter({
    options,
    paramKey,
    parser,
    translationKey,
}: Props) {
    const t = useTranslations();
    const [filterQueryParam, setFilterQueryParam] = useQueryState(
        paramKey,
        parser,
    );
    const [, setPage] = useQueryState('page', paginationSearchParamParser);

    function handleToggleOption(selectedOption: string, checked: boolean) {
        const currentOptions = filterQueryParam ?? [];
        const updated = checked
            ? [...currentOptions, selectedOption]
            : currentOptions.filter((option) => option !== selectedOption);

        setFilterQueryParam(updated);
        setPage(null);
    }

    return (
        <div
            className={`flex items-center gap-x-4 ${filterQueryParam?.length ? 'text-slate-800' : ''}`}
        >
            {' '}
            {t(`${translationKey}.label`)}
            <DropdownMenu>
                <DropdownMenuTrigger asChild>
                    <Button
                        data-cy={`${paramKey}-button`}
                        className="relative"
                        variant="tertiaryGray"
                        size={'icon'}
                        rightIcon={
                            <ListFilter
                                className={[
                                    'h-4 w-4',
                                    filterQueryParam?.length
                                        ? 'text-gray-400'
                                        : 'text-iconSecondary',
                                ].join(' ')}
                            />
                        }
                    >
                        {filterQueryParam?.length ? (
                            <Badge
                                className="text-white-solid absolute top-0 right-0 flex h-5 w-5 flex-col items-center justify-center rounded-full px-1 text-[10px] tabular-nums"
                                variant="primary"
                            >
                                {filterQueryParam.length}
                            </Badge>
                        ) : null}
                    </Button>
                </DropdownMenuTrigger>
                <DropdownMenuContent className="flex flex-col gap-y-4 p-4">
                    {/* A checkbox input inside <DropdownMenuItem asChild> got the
                        menu item handlers, which undid every toggle (#32). The
                        URL is the only source of truth for the checked state. */}
                    {options.map((option) => (
                        <DropdownMenuCheckboxItem
                            key={option}
                            data-cy={`option-${option}`}
                            checked={
                                filterQueryParam?.includes(option) ?? false
                            }
                            onCheckedChange={(checked) =>
                                handleToggleOption(option, checked)
                            }
                        >
                            <span data-cy={`option-${option}-label`}>
                                {t(`${translationKey}.${option}`)}
                            </span>
                        </DropdownMenuCheckboxItem>
                    ))}
                </DropdownMenuContent>
            </DropdownMenu>
        </div>
    );
}
