import React, { useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import { useI18n } from '../../contexts/I18nContext';
import { fetchDepartments, fetchLocalities } from '../../services/referenceService';
import { DepartmentReference, LocalityReference } from '../../types/api';

export const HomePage: React.FC = () => {
  const { t, language } = useI18n();
  const [activeTab, setActiveTab] = useState<'localities' | 'departments'>('localities');
  const [localities, setLocalities] = useState<LocalityReference[]>([]);
  const [departments, setDepartments] = useState<DepartmentReference[]>([]);
  const [loading, setLoading] = useState<boolean>(true);
  const [error, setError] = useState<boolean>(false);

  useEffect(() => {
    let active = true;
    const load = async () => {
      setLoading(true);
      setError(false);
      try {
        const [locData, deptData] = await Promise.all([
          fetchLocalities(),
          fetchDepartments(),
        ]);
        if (active) {
          setLocalities(locData);
          setDepartments(deptData);
        }
      } catch {
        if (active) {
          setError(true);
        }
      } finally {
        if (active) {
          setLoading(false);
        }
      }
    };
    void load();
    return () => {
      active = false;
    };
  }, []);

  return (
    <div>
      <section className="hero">
        <span className="hero-badge">{t.app.phaseBadge}</span>
        <h1>{t.home.heroTitle}</h1>
        <p>{t.home.heroSubtitle}</p>
        <div className="hero-actions">
          <Link to="/facilities" className="btn btn-secondary">
            {t.home.browseFacilitiesCta}
          </Link>
          <Link to="/login" className="btn btn-outline-light">
            {t.home.ministryLoginCta}
          </Link>
        </div>
      </section>

      <section aria-labelledby="overview-heading" style={{ marginBottom: '2rem' }}>
        <h2 id="overview-heading" className="section-title">
          {t.home.overviewTitle}
        </h2>
        <div className="grid grid-2" style={{ marginTop: '1rem' }}>
          <article className="card">
            <h3>{t.home.overviewCards.publicAccessTitle}</h3>
            <p>{t.home.overviewCards.publicAccessDesc}</p>
          </article>
          <article className="card">
            <h3>{t.home.overviewCards.departmentsTitle}</h3>
            <p>{t.home.overviewCards.departmentsDesc}</p>
          </article>
          <article className="card">
            <h3>{t.home.overviewCards.localitiesTitle}</h3>
            <p>{t.home.overviewCards.localitiesDesc}</p>
          </article>
          <article className="card">
            <h3>{t.home.overviewCards.privacyTitle}</h3>
            <p>{t.home.overviewCards.privacyDesc}</p>
          </article>
        </div>
      </section>

      <section aria-labelledby="reference-heading">
        <h2 id="reference-heading" className="section-title">
          {t.home.referencePreviewTitle}
        </h2>
        <p className="section-subtitle">{t.home.referencePreviewSubtitle}</p>

        <div className="tabs" role="tablist">
          <button
            type="button"
            role="tab"
            aria-selected={activeTab === 'localities'}
            className={`tab-btn${activeTab === 'localities' ? ' active' : ''}`}
            onClick={() => setActiveTab('localities')}
          >
            {t.home.localitiesTab}
          </button>
          <button
            type="button"
            role="tab"
            aria-selected={activeTab === 'departments'}
            className={`tab-btn${activeTab === 'departments' ? ' active' : ''}`}
            onClick={() => setActiveTab('departments')}
          >
            {t.home.departmentsTab}
          </button>
        </div>

        {loading && <div className="card">{t.home.loadingReference}</div>}
        {!loading && error && (
          <div className="alert alert-warning" role="status">
            {t.home.referenceError}
          </div>
        )}

        {!loading && !error && activeTab === 'localities' && (
          <ul className="data-list">
            {localities.map((loc) => (
              <li key={loc.id} className="data-list-item">
                <span>{language === 'ar' ? loc.name_ar : loc.name_en}</span>
                {loc.is_provisional && (
                  <span className="badge badge-warning">{t.home.provisionalBadge}</span>
                )}
              </li>
            ))}
          </ul>
        )}

        {!loading && !error && activeTab === 'departments' && (
          <ul className="data-list">
            {departments.map((dept) => (
              <li key={dept.id} className="data-list-item">
                <span>{language === 'ar' ? dept.name_ar : dept.name_en}</span>
                <span className="badge badge-neutral">{dept.code}</span>
              </li>
            ))}
          </ul>
        )}
      </section>
    </div>
  );
};

export default HomePage;
