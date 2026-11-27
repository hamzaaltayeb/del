import React from 'react';
import { useI18n } from '../contexts/I18nContext';

export const LoadingState: React.FC<{ label?: string }> = ({ label }) => {
  const { t } = useI18n();
  return (
    <div className="card" role="status" aria-live="polite">
      <p>{label ?? t.common.loading}</p>
    </div>
  );
};
