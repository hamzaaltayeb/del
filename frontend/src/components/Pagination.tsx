import React from 'react';
import { useI18n } from '../contexts/I18nContext';
import { PaginationMeta } from '../types/api';

interface PaginationProps {
  meta?: PaginationMeta;
  onPageChange: (page: number) => void;
}

export const Pagination: React.FC<PaginationProps> = ({ meta, onPageChange }) => {
  const { t, formatNumber } = useI18n();
  const current = meta?.current_page ?? 1;
  const last = meta?.last_page ?? 1;
  const total = meta?.total ?? 0;

  if (last <= 1) {
    return total > 0 ? (
      <div className="pagination-bar">
        <span>
          {t.common.totalLabel}: {formatNumber(total)}
        </span>
      </div>
    ) : null;
  }

  return (
    <nav className="pagination-bar" aria-label={t.common.paginationLabel}>
      <button
        type="button"
        className="btn btn-secondary btn-sm"
        disabled={current <= 1}
        onClick={() => onPageChange(current - 1)}
      >
        {t.common.previousPage}
      </button>
      <span>
        {t.common.pageOf
          .replace('{current}', formatNumber(current))
          .replace('{last}', formatNumber(last))}{' '}
        ({t.common.totalLabel}: {formatNumber(total)})
      </span>
      <button
        type="button"
        className="btn btn-secondary btn-sm"
        disabled={current >= last}
        onClick={() => onPageChange(current + 1)}
      >
        {t.common.nextPage}
      </button>
    </nav>
  );
};
