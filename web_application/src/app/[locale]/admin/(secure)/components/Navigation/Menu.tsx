'use client';

import SidebarFooter from '@/app/components/SidebarFooter';
import List, { NavigationListItemType } from './List';
import { useMenu } from './MenuProvider';

interface Props {
    items: NavigationListItemType[];
}

export default function Menu({ items }: Props) {
    const { isOpen } = useMenu();

    return (
        <div
            className={[
                'group z-10 flex flex-col bg-white transition-colors duration-500 md:relative md:bg-white/50',
                isOpen
                    ? 'is-open bg-backgroundGradient fixed inset-0 pt-16 md:pt-0'
                    : 'hidden md:flex',
            ].join(' ')}
        >
            <div
                id="main-navigation"
                className="animate-move-down hidden flex-1 flex-col justify-between overflow-y-auto group-[.is-open]:flex md:flex md:animate-none md:overflow-auto [&::-webkit-scrollbar]:hidden"
            >
                <List items={items} />
                <SidebarFooter />
            </div>
        </div>
    );
}
