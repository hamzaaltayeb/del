import React, { useCallback, useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import { Pagination } from '../../components/Pagination';
import { useI18n } from '../../contexts/I18nContext';
import { fetchPublicFacilities } from '../../services/facilityService';
import { fetchDepartments, fetchLocalities } from '../../services/referenceService';
import {
  DepartmentReference,
  FacilityType,
  LocalityReference,
  PaginationMeta,
  PublicFacilitySummary,
} from '../../types/api';

const FACILITY_TYPES: FacilityType[] = [
  'TEACHING_HOSPITAL',
  'GENERAL_HOSPITAL',
  'SPECIALTY_HOSPITAL',
  'RURAL_HOSPITAL',
  'HEALTH_CENTER',
  'PRIMARY_CARE_UNIT',
];

export const FacilitiesPage: React.FC = () => {
  const { t, language, formatNumber } = useI18n();
  const [localities, setLocalities] = useState<LocalityReference[]>([]);
  const [departments, setDepartments] = useState<DepartmentReference[]>([]);
  const [facilities, setFacilities] = useState<PublicFacilitySummary[]>([]);
  const [meta, setMeta] = useState<PaginationMeta | undefined>(undefined);
  const [loading, setLoading] = useState<boolean>(true);
  const [error, setError] = useState<boolean>(false);

  const [search, setSearch] = useState<string>('');
  const [localityId, setLocalityId] = useState<number | ''>('');
  const [facilityType, setFacilityType] = useState<FacilityType | ''>('');
  const [page, setPage] = useState<number>(1);

  const loadReference = useCallback(async () => {
    const [locData, deptData] = await Promise.all([fetchLocalities(), fetchDepartments()]);
    setLocalities(locData);
    setDepartments(deptData);
  }, []);

  const loadFacilities = useCallback(async () => {
    const res = await fetchPublicFacilities({
      page,
      per_page: 12,
      search: search.trim() || undefined,
      locality_id: localityId,
      facility_type: facilityType,
    });
    setFacilities(Array.isArray(res.data) ? res.data : []);
    setMeta(res.meta);
  }, [page, search, localityId, facilityType]);

  useEffect(() => {
    let active = true;
    const init = async () => {
      setLoading(true);
      setError(false);
      try {
        await Promise.all([loadReference(), loadFacilities()]);
      } catch {
        if (active) setError(true);
      } finally {
        if (active) setLoading(false);
      }
    };
    void init();
    return () => {
      active = false;
    };
  }, [loadReference, loadFacilities]);

  const handleFilterSubmit = (e: React.FormEvent) => {
    e.preventDefault();
    setPage(1);
    void loadFacilities();
  };

  return (
    <div>
      <h1 className="section-title">{t.facilities.title}</h1>
      <p className="section-subtitle">{t.facilities.subtitle}</p>

      <div className="alert alert-info" role="note">
        <strong>{t.facilities.phaseNoticeTitle}: </strong>
        {t.facilities.phaseNoticeBody} {t.facilities.noFakeRecordsNote}
      </div>

      <section className="card" style={{ marginBottom: '1.5rem' }}>
        <form className="filter-bar" onSubmit={handleFilterSubmit}>
          <div className="form-group">
            <label className="form-label" htmlFor="public-facility-search">
              {t.common.search}
            </label>
            <input
              id="public-facility-search"
              type="text"
              className="form-input"
              placeholder={t.facilities.searchPlaceholder}
              value={search}
              onChange={(e) => {
                setSearch(e.target.value);
                setPage(1);
              }}
            />
          </div>

          <div className="form-group">
            <label className="form-label" htmlFor="public-locality-filter">
              {t.facilities.locality}
            </label>
            <select
              id="public-locality-filter"
              className="form-select"
              value={localityId}
              onChange={(e) => {
                setLocalityId(e.target.value ? Number(e.target.value) : '');
                setPage(1);
              }}
            >
              <option value="">{t.facilities.allLocalities}</option>
              {localities.map((loc) => (
                <option key={loc.id} value={loc.id}>
                  {language === 'ar' ? loc.name_ar : loc.name_en}
                </option>
              ))}
            </select>
          </div>

          <div className="form-group">
            <label className="form-label" htmlFor="public-type-filter">
              {t.facilities.facilityType}
            </label>
            <select
              id="public-type-filter"
              className="form-select"
              value={facilityType}
              onChange={(e) => {
                setFacilityType(e.target.value as FacilityType | '');
                setPage(1);
              }}
            >
              <option value="">{t.facilities.allTypes}</option>
              {FACILITY_TYPES.map((ft) => (
                <option key={ft} value={ft}>
                  {t.enums.facilityTypes[ft] ?? ft}
                </option>
              ))}
            </select>
          </div>
        </form>

        {loading && <div>{t.common.loading}</div>}
        {!loading && error && <div className="alert alert-warning">{t.home.referenceError}</div>}

        {!loading && !error && facilities.length === 0 && (
          <p className="text-muted">{t.facilities.noFacilities}</p>
        )}

        {!loading && !error && facilities.length > 0 && (
          <>
            <div className="grid grid-2">
              {facilities.map((facility) => (
                <article key={facility.id} className="card">
                  <div className="section-header-row" style={{ marginBottom: '0.5rem' }}>
                    <h3 style={{ margin: 0 }}>
                      {language === 'ar' ? facility.name_ar : facility.name_en}
                    </h3>
                    <span className="badge badge-neutral">{facility.code}</span>
                  </div>
                  <p style={{ marginBottom: '0.5rem', color: 'var(--color-text-muted)' }}>
                    {t.enums.facilityTypes[facility.facility_type] ?? facility.facility_type} —{' '}
                    {facility.locality
                      ? language === 'ar'
                        ? facility.locality.name_ar
                        : facility.locality.name_en
                      : ''}
                  </p>
                  <div className="inline-actions" style={{ marginBottom: '0.75rem' }}>
                    <span
                      className={`badge ${
                        facility.operational_status === 'ACTIVE' ? 'badge-success' : 'badge-warning'
                      }`}
                    >
                      {t.enums.operationalStatuses[facility.operational_status] ??
                        facility.operational_status}
                    </span>
                    {facility.is_emergency_24_7 && (
                      <span className="badge badge-danger">{t.facilities.emergency247}</span>
                    )}
                    <span className="badge badge-neutral">
                      {t.facilities.beds}: {formatNumber(facility.total_beds)}
                    </span>
                  </div>
                  <Link className="btn btn-secondary btn-sm" to={`/facilities/${facility.id}`}>
                    {t.facilities.viewDetails}
                  </Link>
                </article>
              ))}
            </div>
            <Pagination meta={meta} onPageChange={setPage} />
          </>
        )}
      </section>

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
