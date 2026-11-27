import { getStatement } from '@/actions/statements/get';
import { updateStatementFormAction } from '@/actions/statements/update';
import { EditPageParams } from '@/types/params';
import { notFound } from 'next/navigation';
import { getLocale } from 'next-intl/server';
import { redirect } from '@/i18n/navigation';
import CreateForm from '../../_components/create-form';

interface Props {
    params: EditPageParams;
}

export default async function Page({ params }: Props) {
    const { id } = await params;
    const statement = await getStatement({
        id,
        include: ['transactions', 'financeAccount'],
    });
    const extendedAction = updateStatementFormAction.bind(null, id);

    if (!statement) {
        notFound();
    }

    // statements of bank accounts come from bank imports and cannot be edited
    // (StatementPolicy::update) – show the statement instead of a form that
    // would fail on save
    if (statement.financeAccount?.accountType === 'bank_account') {
        redirect({
            href: `/admin/finances/statements/${id}`,
            locale: await getLocale(),
        });
    }

    return <CreateForm action={extendedAction} data={statement} />;
}
