import React, { useCallback, useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import { Pagination } from '../../../components/Pagination';
import { useAuth } from '../../../contexts/AuthContext';
import { useI18n } from '../../../contexts/I18nContext';
import {
  archiveFacility,
  deleteFacility,
  fetchFacilities,
  publishFacility,
} from '../../../services/facilityService';
import { fetchLocalities } from '../../../services/referenceService';
import {
  FacilityType,
  HealthFacility,
  LocalityReference,
  PaginationMeta,
  PublicationStatus,
} from '../../../types/api';

const FACILITY_TYPES: FacilityType[] = [
  'TEACHING_HOSPITAL',
  'GENERAL_HOSPITAL',
  'SPECIALTY_HOSPITAL',
  'RURAL_HOSPITAL',
  'HEALTH_CENTER',
  'PRIMARY_CARE_UNIT',
];

const PUBLICATION_STATUSES: PublicationStatus[] = ['DRAFT', 'PUBLISHED', 'ARCHIVED'];

export const FacilitiesManagementPage: React.FC = () => {
  const { t, language, formatNumber } = useI18n();
  const { user } = useAuth();
  const isAdmin = user?.role === 'SYSTEM_ADMIN';

  const [facilities, setFacilities] = useState<HealthFacility[]>([]);
  const [localities, setLocalities] = useState<LocalityReference[]>([]);
  const [meta, setMeta] = useState<PaginationMeta | undefined>(undefined);
  const [loading, setLoading] = useState<boolean>(true);
  const [error, setError] = useState<string>('');

  const [search, setSearch] = useState<string>('');
  const [localityId, setLocalityId] = useState<number | ''>('');
  const [facilityType, setFacilityType] = useState<FacilityType | ''>('');
  const [pubStatus, setPubStatus] = useState<PublicationStatus | ''>('');
  const [page, setPage] = useState<number>(1);

  const loadData = useCallback(async () => {
    setLoading(true);
    setError('');
    try {
      const [locData, facRes] = await Promise.all([
        fetchLocalities(),
        fetchFacilities({
          page,
          per_page: 15,
          search: search.trim() || undefined,
          locality_id: localityId,
          facility_type: facilityType,
          publication_status: pubStatus,
        }),
      ]);
      setLocalities(locData);
      setFacilities(Array.isArray(facRes.data) ? facRes.data : []);
      setMeta(facRes.meta);
    } catch (err) {
      setError(err instanceof Error ? err.message : t.common.unexpectedError);
    } finally {
      setLoading(false);
    }
  }, [page, search, localityId, facilityType, pubStatus, t.common.unexpectedError]);

  useEffect(() => {
    void loadData();
  }, [loadData]);

  const handlePublish = async (facilityId: number) => {
    try {
      await publishFacility(facilityId);
      await loadData();
    } catch (err) {
      setError(err instanceof Error ? err.message : t.common.unexpectedError);
    }
  };

  const handleArchive = async (facilityId: number) => {
    const reason = window.prompt(t.facilities.archiveReasonPrompt) ?? '';
    try {
      await archiveFacility(facilityId, reason || undefined);
      await loadData();
    } catch (err) {
      setError(err instanceof Error ? err.message : t.common.unexpectedError);
    }
  };

  const handleDelete = async (facilityId: number) => {
    if (!window.confirm(t.common.confirmDelete)) return;
    try {
      await deleteFacility(facilityId);
      await loadData();
    } catch (err) {
      setError(err instanceof Error ? err.message : t.common.unexpectedError);
    }
  };

  return (
    <div>
      <div className="section-header-row">
        <div>
          <h1 className="section-title" style={{ marginBottom: '0.25rem' }}>
            {t.facilities.manageTitle}
          </h1>
          <p className="section-subtitle" style={{ marginBottom: 0 }}>
            {t.facilities.manageSubtitle}
          </p>
        </div>
        <Link className="btn btn-primary" to="/dashboard/facilities/new">
          {t.facilities.newFacility}
        </Link>
      </div>

      {error && <div className="alert alert-danger">{error}</div>}

      <section className="card">
        <div className="filter-bar">
          <div className="form-group">
            <label className="form-label" htmlFor="admin-fac-search">
              {t.common.search}
            </label>
            <input
              id="admin-fac-search"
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
            <label className="form-label" htmlFor="admin-fac-locality">
              {t.facilities.locality}
            </label>
            <select
              id="admin-fac-locality"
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
            <label className="form-label" htmlFor="admin-fac-type">
              {t.facilities.facilityType}
            </label>
            <select
              id="admin-fac-type"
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

          <div className="form-group">
            <label className="form-label" htmlFor="admin-fac-pub">
              {t.facilities.publicationStatus}
            </label>
            <select
              id="admin-fac-pub"
              className="form-select"
              value={pubStatus}
              onChange={(e) => {
                setPubStatus(e.target.value as PublicationStatus | '');
                setPage(1);
              }}
            >
              <option value="">{t.facilities.allPublicationStatuses}</option>
              {PUBLICATION_STATUSES.map((ps) => (
                <option key={ps} value={ps}>
                  {t.enums.publicationStatuses[ps] ?? ps}
                </option>
              ))}
            </select>
          </div>
        </div>

        {loading ? (
          <div>{t.common.loading}</div>
        ) : facilities.length === 0 ? (
          <p>{t.common.noData}</p>
        ) : (
          <>
            <div className="table-responsive">
              <table className="data-table">
                <thead>
                  <tr>
                    <th>{t.facilities.code}</th>
                    <th>{language === 'ar' ? t.facilities.nameAr : t.facilities.nameEn}</th>
                    <th>{t.facilities.locality}</th>
                    <th>{t.facilities.facilityType}</th>
                    <th>{t.facilities.publicationStatus}</th>
                    <th>{t.facilities.beds}</th>
                    <th>{t.common.actions}</th>
                  </tr>
                </thead>
                <tbody>
                  {facilities.map((fac) => (
                    <tr key={fac.id}>
                      <td>{fac.code}</td>
                      <td>
                        <Link to={`/dashboard/facilities/${fac.id}`}>
                          <strong>{language === 'ar' ? fac.name_ar : fac.name_en}</strong>
                        </Link>
                      </td>
                      <td>
                        {fac.locality
                          ? language === 'ar'
                            ? fac.locality.name_ar
                            : fac.locality.name_en
                          : '-'}
                      </td>
                      <td>{t.enums.facilityTypes[fac.facility_type] ?? fac.facility_type}</td>
                      <td>
                        <span
                          className={`badge ${
                            fac.publication_status === 'PUBLISHED'
                              ? 'badge-success'
                              : fac.publication_status === 'ARCHIVED'
                                ? 'badge-neutral'
                                : 'badge-warning'
                          }`}
                        >
                          {t.enums.publicationStatuses[fac.publication_status] ??
                            fac.publication_status}
                        </span>
                      </td>
                      <td>{formatNumber(fac.total_beds)}</td>
                      <td>
                        <div className="inline-actions">
                          <Link
                            className="btn btn-secondary btn-sm"
                            to={`/dashboard/facilities/${fac.id}`}
                          >
                            {t.facilities.viewDetails}
                          </Link>
                          <Link
                            className="btn btn-secondary btn-sm"
                            to={`/dashboard/facilities/${fac.id}/edit`}
                          >
                            {t.common.edit}
                          </Link>
                          {fac.publication_status !== 'PUBLISHED' && (
                            <button
                              type="button"
                              className="btn btn-primary btn-sm"
                              onClick={() => void handlePublish(fac.id)}
                            >
                              {t.facilities.publish}
                            </button>
                          )}
                          {fac.publication_status !== 'ARCHIVED' && (
                            <button
                              type="button"
                              className="btn btn-secondary btn-sm"
                              onClick={() => void handleArchive(fac.id)}
                            >
                              {t.facilities.archive}
                            </button>
                          )}
                          {isAdmin && (
                            <button
                              type="button"
                              className="btn btn-danger btn-sm"
                              onClick={() => void handleDelete(fac.id)}
                            >
                              {t.common.delete}
                            </button>
                          )}
                        </div>
                      </td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
            <Pagination meta={meta} onPageChange={setPage} />
          </>
        )}
      </section>
    </div>
  );
};

export default FacilitiesManagementPage;
