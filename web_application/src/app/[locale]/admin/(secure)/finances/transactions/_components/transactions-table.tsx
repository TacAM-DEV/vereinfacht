'use client';

import { useTranslations, useLocale } from 'next-intl';
import Empty from '@/app/components/Empty';
import CurrencyCell from '@/app/components/Table/CurrencyCell';
import { DataTable } from '@/app/components/Table/DataTable';
import TextCell from '@/app/components/Table/TextCell';
import { ResourceName } from '@/resources/resource';
import { TTransactionDeserialized } from '@/types/resources';
import { formatDate } from '@/utils/dates';
import { ColumnDef } from '@tanstack/react-table';
import { AssignmentBadge } from '@/app/components/AssignmentsBadge';
import LinkCell from '@/app/components/Table/LinkCell';
interface TransactionsListProps {
    transactions: TTransactionDeserialized[];
    totalPages: number;
}

export default function TransactionsTable({
    transactions,
    totalPages,
}: TransactionsListProps) {
    const t = useTranslations();
    const locale = useLocale();

    const columns: ColumnDef<TTransactionDeserialized>[] = [
        {
            accessorKey: 'title',
            meta: {
                mobileLabel: t('transaction.title.label'),
            } as any,
            header: t('transaction.title.label'),
            cell: ({ row }) => (
                <LinkCell
                    href={`/admin/finances/transactions/${row.original.id}`}
                    // long bank titles would make the table wider than the page
                    className="md:max-w-64"
                    title={
                        <span
                            className="block truncate"
                            title={row.getValue<string>('title')}
                        >
                            {row.getValue<string>('title')}
                        </span>
                    }
                />
            ),
        },
        // the amount and status right after the name, so they are visible
        // without scrolling horizontally
        {
            accessorKey: 'amount',
            meta: {
                mobileLabel: t('transaction.amount.label'),
            } as any,
            header: t('transaction.amount.label'),
            cell: ({ row }) => {
                const { originalAmount, originalCurrency } = row.original;

                return (
                    <div className="flex flex-col items-end">
                        <CurrencyCell value={row.getValue('amount')} />
                        {/* converted from another currency on import */}
                        {originalCurrency && originalAmount != null && (
                            <TextCell className="text-xs text-slate-500">
                                {new Intl.NumberFormat(locale, {
                                    style: 'currency',
                                    currency: originalCurrency,
                                }).format(Number(originalAmount))}
                            </TextCell>
                        )}
                    </div>
                );
            },
        },
        {
            accessorKey: 'status',
            meta: {
                mobileLabel: t('transaction.status.label'),
            } as any,
            header: t('transaction.status.label'),
            cell: ({ row }) => (
                <AssignmentBadge
                    status={row.getValue<string>('status')}
                    label={t(`transaction.status.${row.getValue('status')}`)}
                />
            ),
        },
        {
            accessorKey: 'bookedAt',
            meta: {
                mobileLabel: t('transaction.booked_at.label'),
            } as any,
            header: t('transaction.booked_at.label'),
            cell: ({ row }) => (
                <TextCell>
                    {formatDate(row.getValue('bookedAt'), locale, 'dd.MM.yyyy')}
                </TextCell>
            ),
        },
        {
            accessorKey: 'valuedAt',
            meta: {
                mobileLabel: t('transaction.valued_at.label'),
            } as any,
            header: t('transaction.valued_at.label'),
            cell: ({ row }) => (
                <TextCell>
                    {formatDate(row.getValue('valuedAt'), locale, 'dd.MM.yyyy')}
                </TextCell>
            ),
        },
        {
            accessorKey: 'description',
            meta: {
                mobileLabel: t('transaction.description.label'),
            } as any,
            header: t('transaction.description.label'),
            cell: ({ row }) => (
                <TextCell truncate>{row.getValue('description')}</TextCell>
            ),
        },
        {
            accessorKey: 'bankIban',
            meta: {
                mobileLabel: t('transaction.iban.label'),
            } as any,
            header: t('transaction.iban.label'),
            cell: ({ row }) => (
                <TextCell className="break-all whitespace-normal! md:break-normal md:whitespace-nowrap!">
                    {row.getValue('bankIban')}
                </TextCell>
            ),
        },
    ];

    if (transactions.length === 0) {
        return (
            <div className="flex h-full w-full items-center justify-center">
                <Empty
                    text={t('resource.no_resources_found', {
                        name: t('transaction.title.other'),
                    })}
                />
            </div>
        );
    }

    return (
        <DataTable
            data={transactions}
            columns={columns}
            resourceName={'finances/transactions' as ResourceName}
            totalPages={totalPages}
            canEdit={false}
            canView={true}
            defaultColumn={{
                size: 150,
                enableResizing: false,
            }}
        />
    );
}
