import React, { useEffect, useState } from 'react';
import { useI18n } from '../../contexts/I18nContext';
import { fetchDepartments, fetchLocalities } from '../../services/referenceService';
import { DepartmentReference, LocalityReference } from '../../types/api';

export const FacilitiesPage: React.FC = () => {
  const { t, language } = useI18n();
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
      <h1 className="section-title">{t.facilities.title}</h1>
      <p className="section-subtitle">{t.facilities.subtitle}</p>

      <div className="alert alert-info" role="note">
        <strong>{t.facilities.phaseNoticeTitle}: </strong>
        {t.facilities.phaseNoticeBody} {t.facilities.noFakeRecordsNote}
      </div>

      {loading && <div className="card">{t.common.loading}</div>}
      {!loading && error && (
        <div className="alert alert-warning">{t.home.referenceError}</div>
      )}

      {!loading && !error && (
        <div className="grid grid-2" style={{ alignItems: 'start' }}>
          <section className="card">
            <h3>{t.facilities.localitiesHeading}</h3>
            <p style={{ marginBottom: '0.85rem' }}>{t.facilities.provisionalNote}</p>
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
          </section>

          <section className="card">
            <h3>{t.facilities.departmentsHeading}</h3>
            <ul className="data-list" style={{ marginTop: '0.85rem' }}>
              {departments.map((dept) => (
                <li key={dept.id} className="data-list-item">
                  <span>{language === 'ar' ? dept.name_ar : dept.name_en}</span>
                  <span className="badge badge-neutral">{dept.sort_order}</span>
                </li>
              ))}
            </ul>
          </section>
        </div>
      )}
    </div>
  );
};

export default FacilitiesPage;
