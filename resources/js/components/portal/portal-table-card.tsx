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
        <Card className={cn('min-w-0 max-w-full overflow-hidden border shadow-sm', className)}>
            <CardHeader className="bg-muted/30 border-b pb-4">
                <CardTitle className="text-base">{title}</CardTitle>
                {description && <CardDescription>{description}</CardDescription>}
            </CardHeader>
            <CardContent className="min-w-0 p-0">{isEmpty ? <p className="text-muted-foreground p-6 text-sm">{emptyMessage}</p> : children}</CardContent>
        </Card>
    );
}

export function PortalTable({ className, children }: { className?: string; children: React.ReactNode }) {
    return (
        <div className={cn('min-w-0 max-w-full overflow-x-auto overscroll-x-contain', className)}>
            <Table className="min-w-max">{children}</Table>
        </div>
    );
}

export function PortalTableHead({ className, ...props }: React.ComponentProps<typeof TableHead>) {
    return (
        <TableHead
            className={cn('bg-muted/40 text-muted-foreground px-3 py-3 text-xs font-medium tracking-wider whitespace-nowrap uppercase sm:px-4', className)}
            {...props}
        />
    );
}

export function PortalTableHeader({ className, ...props }: React.ComponentProps<typeof TableHeader>) {
    return <TableHeader className={cn('[&_tr]:border-b', className)} {...props} />;
}

export function PortalTableRow({ className, ...props }: React.ComponentProps<typeof TableRow>) {
    return <TableRow className={cn('hover:bg-muted/40 transition-colors', className)} {...props} />;
}

export function PortalTableCell({ className, ...props }: React.ComponentProps<typeof TableCell>) {
    return <TableCell className={cn('max-w-[10rem] px-3 py-3 align-middle sm:max-w-none sm:px-4', className)} {...props} />;
}

export { TableBody };
