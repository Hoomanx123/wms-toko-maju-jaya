import { ChevronLeft, ChevronRight } from 'lucide-react';
import type { Pagination as PaginationData } from '../types';

interface PaginationProps {
  pagination: PaginationData | null;
  onPageChange: (page: number) => void;
}

export function Pagination({ pagination, onPageChange }: PaginationProps) {
  if (!pagination) return null;

  const count = Number(pagination.page_count || 0);
  const total = Number(pagination.total || 0);
  const current = Number(pagination.page || 1);

  return (
    <div className="d-flex justify-content-end align-items-center gap-2" data-pagination>
      <span className="text-muted small">
        {total} data · Halaman {count ? current : 0} dari {count}
      </span>
      <button
        type="button"
        className="pager-btn"
        disabled={current <= 1}
        onClick={() => onPageChange(current - 1)}
      >
        <ChevronLeft size={14} strokeWidth={1.5} />
        <span>Sebelumnya</span>
      </button>
      <button
        type="button"
        className="pager-btn"
        disabled={!count || current >= count}
        onClick={() => onPageChange(current + 1)}
      >
        <span>Berikutnya</span>
        <ChevronRight size={14} strokeWidth={1.5} />
      </button>
    </div>
  );
}
