import React, { useCallback, useEffect, useState } from 'react';
import { Link, useParams } from 'react-router-dom';
import { useAuth } from '../../../contexts/AuthContext';
import { useI18n } from '../../../contexts/I18nContext';
import {
  addFacilityDepartment,
  deleteFacilityDepartment,
  fetchFacility,
  fetchFacilityDepartments,
} from '../../../services/facilityService';
import { fetchDepartments } from '../../../services/referenceService';
import {
  DepartmentOperationalStatus,
  DepartmentReference,
  FacilityDepartment,
  HealthFacility,
} from '../../../types/api';
import { EquipmentSection } from './EquipmentSection';
import { ImagesSection } from './ImagesSection';
import { NeedsSection } from './NeedsSection';

type TabKey = 'overview' | 'departments' | 'equipment' | 'images' | 'needs';

export const FacilityDetailAdminPage: React.FC = () => {
  const { id } = useParams<{ id: string }>();
  const facilityId = Number(id);
  const { t, language, formatNumber } = useI18n();
  const { user } = useAuth();
  const isAdmin = user?.role === 'SYSTEM_ADMIN';

  const [tab, setTab] = useState<TabKey>('overview');
  const [facility, setFacility] = useState<HealthFacility | null>(null);
  const [departments, setDepartments] = useState<FacilityDepartment[]>([]);
  const [catalog, setCatalog] = useState<DepartmentReference[]>([]);
  const [loading, setLoading] = useState<boolean>(true);
  const [error, setError] = useState<string>('');

  const [selectedCatalogId, setSelectedCatalogId] = useState<number>(0);
  const [deptOpStatus, setDeptOpStatus] = useState<DepartmentOperationalStatus>('OPERATIONAL');
  const [bedCapacity, setBedCapacity] = useState<number>(0);
  const [serviceHours, setServiceHours] = useState<string>('');
  const [isPublicVisible, setIsPublicVisible] = useState<boolean>(true);

  const load = useCallback(async () => {
    if (!facilityId) return;
    setLoading(true);
    setError('');
    try {
      const [fac, facDepts, deptCatalog] = await Promise.all([
        fetchFacility(facilityId),
        fetchFacilityDepartments(facilityId),
        fetchDepartments(),
      ]);
      setFacility(fac);
      setDepartments(facDepts);
      setCatalog(deptCatalog);
      const assignedIds = new Set(facDepts.map((d) => d.department_catalog_id));
      const firstAvailable = deptCatalog.find((c) => !assignedIds.has(c.id));
      setSelectedCatalogId(firstAvailable ? firstAvailable.id : 0);
    } catch (err) {
      setError(err instanceof Error ? err.message : t.common.unexpectedError);
    } finally {
      setLoading(false);
    }
  }, [facilityId, t.common.unexpectedError]);

  useEffect(() => {
    void load();
  }, [load]);

  const handleAddDepartment = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!selectedCatalogId) return;
    setError('');
    try {
      await addFacilityDepartment(facilityId, {
        department_catalog_id: selectedCatalogId,
        is_active: true,
        operational_status: deptOpStatus,
        bed_capacity: bedCapacity,
        service_hours: serviceHours || null,
        is_public_visible: isPublicVisible,
      });
      setServiceHours('');
      setBedCapacity(0);
      await load();
    } catch (err) {
      setError(err instanceof Error ? err.message : t.common.unexpectedError);
    }
  };

  const handleDeleteDepartment = async (departmentId: number) => {
    if (!window.confirm(t.common.confirmDelete)) return;
    try {
      await deleteFacilityDepartment(facilityId, departmentId);
      await load();
    } catch (err) {
      setError(err instanceof Error ? err.message : t.common.unexpectedError);
    }
  };

  if (loading) return <div className="card">{t.common.loading}</div>;
  if (!facility) return <div className="alert alert-danger">{error || t.common.noData}</div>;

  const assignedIds = new Set(departments.map((d) => d.department_catalog_id));
  const availableCatalog = catalog.filter((c) => !assignedIds.has(c.id));

  return (
    <div>
      <div className="section-header-row">
        <div>
          <h1 className="section-title" style={{ marginBottom: '0.25rem' }}>
            {language === 'ar' ? facility.name_ar : facility.name_en}
          </h1>
          <p className="section-subtitle" style={{ marginBottom: 0 }}>
            {facility.code} — {t.enums.facilityTypes[facility.facility_type] ?? facility.facility_type}
          </p>
        </div>
        <div className="inline-actions">
          <Link className="btn btn-secondary btn-sm" to={`/dashboard/facilities/${facility.id}/edit`}>
            {t.common.edit}
          </Link>
          <Link className="btn btn-secondary btn-sm" to="/dashboard/facilities">
            {t.common.back}
          </Link>
        </div>
      </div>

      {error && <div className="alert alert-danger">{error}</div>}

      <div className="tabs-bar" role="tablist">
        {(['overview', 'departments', 'equipment', 'images', 'needs'] as TabKey[]).map((key) => (
          <button
            key={key}
            type="button"
            role="tab"
            aria-selected={tab === key}
            className={`tab-btn${tab === key ? ' active' : ''}`}
            onClick={() => setTab(key)}
          >
            {t.facilities.tabs[key]}
          </button>
        ))}
      </div>

      {tab === 'overview' && (
        <section className="card">
          <table className="detail-table">
            <tbody>
              <tr>
                <th>{t.facilities.code}</th>
                <td>{facility.code}</td>
              </tr>
              <tr>
                <th>{t.facilities.locality}</th>
                <td>
                  {facility.locality
                    ? language === 'ar'
                      ? facility.locality.name_ar
                      : facility.locality.name_en
                    : '-'}
                </td>
              </tr>
              <tr>
                <th>{t.facilities.publicationStatus}</th>
                <td>
                  {t.enums.publicationStatuses[facility.publication_status] ??
                    facility.publication_status}
                </td>
              </tr>
              <tr>
                <th>{t.facilities.operationalStatus}</th>
                <td>
                  {t.enums.operationalStatuses[facility.operational_status] ??
                    facility.operational_status}
                </td>
              </tr>
              <tr>
                <th>{t.facilities.beds}</th>
                <td>
                  {formatNumber(facility.total_beds)} ({t.facilities.icuBeds}:{' '}
                  {formatNumber(facility.icu_beds)})
                </td>
              </tr>
              <tr>
                <th>{t.facilities.publicPhone}</th>
                <td>{facility.public_phone || '-'}</td>
              </tr>
              <tr>
                <th>{t.facilities.internalPhone}</th>
                <td>{facility.internal_phone || '-'}</td>
              </tr>
              <tr>
                <th>{t.facilities.internalEmail}</th>
                <td>{facility.internal_email || '-'}</td>
              </tr>
              <tr>
                <th>{t.facilities.notes}</th>
                <td>{facility.notes || '-'}</td>
              </tr>
            </tbody>
          </table>
        </section>
      )}

      {tab === 'departments' && (
        <section className="card">
          <h3>{t.facilities.departmentsListHeading}</h3>
          {availableCatalog.length > 0 && (
            <form
              onSubmit={handleAddDepartment}
              style={{
                marginBottom: '1.25rem',
                padding: '1rem',
                backgroundColor: 'var(--color-bg)',
                borderRadius: 'var(--radius-sm)',
              }}
            >
              <div className="grid grid-2">
                <div className="form-group">
                  <label className="form-label">{t.facilities.selectDepartment}</label>
                  <select
                    className="form-select"
                    value={selectedCatalogId}
                    onChange={(e) => setSelectedCatalogId(Number(e.target.value))}
                  >
                    {availableCatalog.map((c) => (
                      <option key={c.id} value={c.id}>
                        {language === 'ar' ? c.name_ar : c.name_en}
                      </option>
                    ))}
                  </select>
                </div>
                <div className="form-group">
                  <label className="form-label">{t.facilities.operationalStatus}</label>
                  <select
                    className="form-select"
                    value={deptOpStatus}
                    onChange={(e) =>
                      setDeptOpStatus(e.target.value as DepartmentOperationalStatus)
                    }
                  >
                    <option value="OPERATIONAL">{t.enums.departmentStatuses.OPERATIONAL}</option>
                    <option value="LIMITED">{t.enums.departmentStatuses.LIMITED}</option>
                    <option value="SUSPENDED">{t.enums.departmentStatuses.SUSPENDED}</option>
                  </select>
                </div>
                <div className="form-group">
                  <label className="form-label">{t.facilities.bedCapacity}</label>
                  <input
                    type="number"
                    min={0}
                    className="form-input"
                    value={bedCapacity}
                    onChange={(e) => setBedCapacity(Number(e.target.value))}
                  />
                </div>
                <div className="form-group">
                  <label className="form-label">{t.facilities.serviceHours}</label>
                  <input
                    className="form-input"
                    value={serviceHours}
                    onChange={(e) => setServiceHours(e.target.value)}
                  />
                </div>
              </div>
              <div className="form-group">
                <label style={{ display: 'flex', alignItems: 'center', gap: '0.5rem' }}>
                  <input
                    type="checkbox"
                    checked={isPublicVisible}
                    onChange={(e) => setIsPublicVisible(e.target.checked)}
                  />
                  <span>{t.facilities.publicVisible}</span>
                </label>
              </div>
              <button type="submit" className="btn btn-primary btn-sm">
                {t.facilities.addDepartment}
              </button>
            </form>
          )}

          {departments.length === 0 ? (
            <p>{t.facilities.noDepartments}</p>
          ) : (
            <div className="table-responsive">
              <table className="data-table">
                <thead>
                  <tr>
                    <th>{t.facilities.tabs.departments}</th>
                    <th>{t.facilities.operationalStatus}</th>
                    <th>{t.facilities.bedCapacity}</th>
                    <th>{t.facilities.serviceHours}</th>
                    <th>{t.facilities.publicVisible}</th>
                    {isAdmin && <th>{t.common.actions}</th>}
                  </tr>
                </thead>
                <tbody>
                  {departments.map((d) => (
                    <tr key={d.id}>
                      <td>
                        {d.department_catalog
                          ? language === 'ar'
                            ? d.department_catalog.name_ar
                            : d.department_catalog.name_en
                          : d.department_catalog_id}
                      </td>
                      <td>
                        {t.enums.departmentStatuses[d.operational_status] ?? d.operational_status}
                      </td>
                      <td>{formatNumber(d.bed_capacity)}</td>
                      <td>{d.service_hours || '-'}</td>
                      <td>{d.is_public_visible ? t.common.yes : t.common.no}</td>
                      {isAdmin && (
                        <td>
                          <button
                            type="button"
                            className="btn btn-danger btn-sm"
                            onClick={() => void handleDeleteDepartment(d.id)}
                          >
                            {t.common.delete}
                          </button>
                        </td>
                      )}
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
          )}
        </section>
      )}

      {tab === 'equipment' && (
        <EquipmentSection facilityId={facilityId} departments={departments} />
      )}
      {tab === 'images' && <ImagesSection facilityId={facilityId} />}
      {tab === 'needs' && <NeedsSection facilityId={facilityId} departments={departments} />}
    </div>
  );
};

export default FacilityDetailAdminPage;
