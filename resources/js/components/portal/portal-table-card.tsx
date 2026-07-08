import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { cn } from '@/lib/utils';

interface PortalTableCardProps {
    title: string;
    description?: string;
    children?: React.ReactNode;
    emptyMessage?: string;
    isEmpty?: boolean;
    className?: string;
}

export function PortalTableCard({ title, description, children, emptyMessage, isEmpty = false, className }: PortalTableCardProps) {
    return (
        <Card className={cn('overflow-hidden border shadow-sm', className)}>
            <CardHeader className="border-b bg-muted/30 pb-4">
                <CardTitle className="text-base">{title}</CardTitle>
                {description && <CardDescription>{description}</CardDescription>}
            </CardHeader>
            <CardContent className="p-0">
                {isEmpty ? <p className="p-6 text-sm text-muted-foreground">{emptyMessage}</p> : children}
            </CardContent>
        </Card>
    );
}

export function PortalTable({ className, children }: { className?: string; children: React.ReactNode }) {
    return (
        <div className={cn('overflow-x-auto', className)}>
            <Table>{children}</Table>
        </div>
    );
}

export function PortalTableHead({ className, ...props }: React.ComponentProps<typeof TableHead>) {
    return (
        <TableHead
            className={cn('bg-muted/40 px-4 text-xs font-medium uppercase tracking-wider text-muted-foreground', className)}
            {...props}
        />
    );
}

export function PortalTableHeader({ className, ...props }: React.ComponentProps<typeof TableHeader>) {
    return <TableHeader className={cn('[&_tr]:border-b', className)} {...props} />;
}

export function PortalTableRow({ className, ...props }: React.ComponentProps<typeof TableRow>) {
    return <TableRow className={cn('transition-colors hover:bg-muted/40', className)} {...props} />;
}

export function PortalTableCell({ className, ...props }: React.ComponentProps<typeof TableCell>) {
    return <TableCell className={cn('px-4 py-3', className)} {...props} />;
}

export { TableBody };
