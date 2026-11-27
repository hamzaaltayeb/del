import React, { useEffect, useState } from 'react';
import { useAuth } from '../../contexts/AuthContext';
import { useI18n } from '../../contexts/I18nContext';
import {
  fetchDepartments,
  fetchDiagnosticTests,
  fetchIndicators,
  fetchLocalities,
  fetchMedicines,
} from '../../services/referenceService';

interface CatalogCounts {
  localities: number;
  departments: number;
  indicators: number;
  tests: number;
  medicines: number;
}

export const DashboardPage: React.FC = () => {
  const { user } = useAuth();
  const { t, formatNumber } = useI18n();
  const [counts, setCounts] = useState<CatalogCounts | null>(null);
  const [loading, setLoading] = useState<boolean>(true);

  useEffect(() => {
    let active = true;
    const loadCounts = async () => {
      try {
        const [locs, depts, inds, tests, meds] = await Promise.all([
          fetchLocalities(),
          fetchDepartments(),
          fetchIndicators(),
          fetchDiagnosticTests(),
          fetchMedicines(),
        ]);
        if (active) {
          setCounts({
            localities: locs.length,
            departments: depts.length,
            indicators: inds.length,
            tests: tests.length,
            medicines: meds.length,
          });
        }
      } catch {
        if (active) {
          setCounts(null);
        }
      } finally {
        if (active) {
          setLoading(false);
        }
      }
    };
    void loadCounts();
    return () => {
      active = false;
    };
  }, []);

  if (!user) {
    return null;
  }

  const roleLabel =
    user.role === 'SYSTEM_ADMIN'
      ? t.dashboard.systemAdminRole
      : t.dashboard.ministryUserRole;

  return (
    <div>
      <h1 className="section-title">{t.dashboard.title}</h1>
      <p className="section-subtitle">{t.dashboard.subtitle}</p>

      <div className="card" style={{ marginBottom: '1.25rem' }}>
        <p style={{ color: 'var(--color-text)', fontWeight: 600 }}>
          {t.dashboard.welcomePrefix} {user.full_name}
        </p>
        <div style={{ display: 'flex', gap: '0.5rem', marginTop: '0.5rem', flexWrap: 'wrap' }}>
          <span className="badge badge-neutral">
            {t.dashboard.roleLabel}: {roleLabel} ({user.role})
          </span>
          <span className="badge badge-success">{t.dashboard.statusActive}</span>
        </div>
      </div>

      <section aria-labelledby="catalog-summary-heading" style={{ marginBottom: '1.5rem' }}>
        <h2 id="catalog-summary-heading" className="section-title">
          {t.dashboard.catalogSummaryTitle}
        </h2>

        {loading ? (
          <div className="card">{t.common.loading}</div>
        ) : counts ? (
          <div className="grid grid-3" style={{ marginTop: '0.75rem' }}>
            <div className="card">
              <div className="stat-value">{formatNumber(counts.localities)}</div>
              <p>{t.dashboard.localitiesCount}</p>
            </div>
            <div className="card">
              <div className="stat-value">{formatNumber(counts.departments)}</div>
              <p>{t.dashboard.departmentsCount}</p>
            </div>
            <div className="card">
              <div className="stat-value">{formatNumber(counts.indicators)}</div>
              <p>{t.dashboard.indicatorsCount}</p>
            </div>
            <div className="card">
              <div className="stat-value">{formatNumber(counts.tests)}</div>
              <p>{t.dashboard.testsCount}</p>
            </div>
            <div className="card">
              <div className="stat-value">{formatNumber(counts.medicines)}</div>
              <p>{t.dashboard.medicinesCount}</p>
            </div>
          </div>
        ) : (
          <div className="alert alert-warning">{t.home.referenceError}</div>
        )}
      </section>

      <section className="card">
        <h3>{t.dashboard.phase1ScopeTitle}</h3>
        <p>{t.dashboard.phase1ScopeDesc}</p>
      </section>
    </div>
  );
};

export default DashboardPage;
