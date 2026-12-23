import type { ReactNode } from 'react';
import { Inbox } from 'lucide-react';

interface SkeletonRowsProps {
  columns: number;
  rows?: number;
}

export function SkeletonRows({ columns, rows = 5 }: SkeletonRowsProps) {
  return (
    <>
      {Array.from({ length: rows }, (_, rowIdx) => (
        <tr key={rowIdx} aria-hidden="true">
          {Array.from({ length: columns }, (_, colIdx) => (
            <td key={colIdx}>
              <div
                className="wms-skeleton-bar"
                style={{
                  width: colIdx === 0 ? '28px' : colIdx === columns - 1 ? '64px' : '78%',
                }}
              />
            </td>
          ))}
        </tr>
      ))}
    </>
  );
}

interface EmptyTableRowProps {
  colSpan: number;
  title: string;
  description: string;
  icon?: ReactNode;
  action?: ReactNode;
}

export function EmptyTableRow({
  colSpan,
  title,
  description,
  icon,
  action,
}: EmptyTableRowProps) {
  return (
    <tr>
      <td colSpan={colSpan} className="p-0">
        <div className="wms-empty-state">
          <div className="wms-empty-icon">{icon ?? <Inbox size={20} strokeWidth={1.6} />}</div>
          <p className="wms-empty-title">{title}</p>
          <p className="wms-empty-desc">{description}</p>
          {action ? <div className="mt-1">{action}</div> : null}
        </div>
      </td>
    </tr>
  );
}
