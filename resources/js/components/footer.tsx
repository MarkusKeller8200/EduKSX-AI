import { Link, usePage } from '@inertiajs/react';
import {
    AppFooter,
    useViewAlign,
    useViewWidth,
    viewAlignClass,
} from '@eduksx/ui';
import { stageLabel } from '@/lib/app-stage';
import { pageWidthClass } from '@/lib/page-width';
import type { SharedProps } from '@/types/shared';

export default function Footer({ centered = false }: { centered?: boolean }) {
    const page = usePage<SharedProps>();
    const [view] = useViewWidth();
    const [align] = useViewAlign();

    return (
        <AppFooter
            {...page.props.footer}
            stage={stageLabel(page.props.footer.stage) ?? 'stabil'}
            linkComponent={Link}
            widthClassName={pageWidthClass(view, page.component)}
            alignClassName={centered ? 'mx-auto' : viewAlignClass(align, true)}
        />
    );
}
