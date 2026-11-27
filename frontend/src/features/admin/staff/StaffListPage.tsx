import React, { useCallback, useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import { Pagination } from '../../../components/Pagination';
import { useAuth } from '../../../contexts/AuthContext';
import { useI18n } from '../../../contexts/I18nContext';
import { fetchFacilities } from '../../../services/facilityService';
import {
  createStaffMember,
  deleteStaffMember,
  fetchStaffList,
  updateStaffMember,
} from '../../../services/staffService';
import {
  CadreCategory,
  EmploymentStatus,
  EmploymentType,
  HealthFacility,
  PaginationMeta,
  StaffMember,
} from '../../../types/api';

const CADRE_CATEGORIES: CadreCategory[] = [
  'PHYSICIAN',
  'SPECIALIST',
  'PHARMACIST',
  'NURSE',
  'MIDWIFE',
  'LAB_TECHNICIAN',
  'RADIOLOGY_TECHNICIAN',
  'ANESTHESIA_TECHNICIAN',
  'ADMIN_SUPPORT',
  'OTHER',
];

const EMPLOYMENT_TYPES: EmploymentType[] = ['PERMANENT', 'CONTRACT', 'SECONDED', 'VOLUNTEER'];
const EMPLOYMENT_STATUSES: EmploymentStatus[] = ['ACTIVE', 'ON_LEAVE', 'SUSPENDED', 'ARCHIVED'];

export const StaffListPage: React.FC = () => {
  const { t, language } = useI18n();
  const { user } = useAuth();
  const isAdmin = user?.role === 'SYSTEM_ADMIN';

  const [staff, setStaff] = useState<StaffMember[]>([]);
  const [facilities, setFacilities] = useState<HealthFacility[]>([]);
  const [meta, setMeta] = useState<PaginationMeta | undefined>(undefined);
  const [page, setPage] = useState<number>(1);
  const [search, setSearch] = useState<string>('');
  const [cadre, setCadre] = useState<CadreCategory | ''>('');
  const [loading, setLoading] = useState<boolean>(true);
  const [saving, setSaving] = useState<boolean>(false);
  const [error, setError] = useState<string>('');
  const [successMsg, setSuccessMsg] = useState<string>('');
  const [showForm, setShowForm] = useState<boolean>(false);
  const [editingId, setEditingId] = useState<number | null>(null);

  const [employeeCode, setEmployeeCode] = useState('');
  const [fullNameAr, setFullNameAr] = useState('');
  const [fullNameEn, setFullNameEn] = useState('');
  const [cadreCategory, setCadreCategory] = useState<CadreCategory>('PHYSICIAN');
  const [specializationAr, setSpecializationAr] = useState('');
  const [licenseNumber, setLicenseNumber] = useState('');
  const [employmentType, setEmploymentType] = useState<EmploymentType>('PERMANENT');
  const [employmentStatus, setEmploymentStatus] = useState<EmploymentStatus>('ACTIVE');
  const [primaryFacilityId, setPrimaryFacilityId] = useState<number | ''>('');
  const [privatePhone, setPrivatePhone] = useState('');
  const [privateEmail, setPrivateEmail] = useState('');

  const resetForm = () => {
    setEditingId(null);
    setEmployeeCode('');
    setFullNameAr('');
    setFullNameEn('');
    setCadreCategory('PHYSICIAN');
    setSpecializationAr('');
    setLicenseNumber('');
    setEmploymentType('PERMANENT');
    setEmploymentStatus('ACTIVE');
    setPrimaryFacilityId('');
    setPrivatePhone('');
    setPrivateEmail('');
  };

  const load = useCallback(async () => {
    setLoading(true);
    setError('');
    try {
      const [staffRes, facRes] = await Promise.all([
        fetchStaffList({
          page,
          per_page: 15,
          search: search.trim() || undefined,
          cadre_category: cadre,
        }),
        fetchFacilities({ per_page: 100 }),
      ]);
      setStaff(Array.isArray(staffRes.data) ? staffRes.data : []);
      setMeta(staffRes.meta);
      setFacilities(Array.isArray(facRes.data) ? facRes.data : []);
    } catch (err) {
      setError(err instanceof Error ? err.message : t.common.unexpectedError);
    } finally {
      setLoading(false);
    }
  }, [page, search, cadre, t.common.unexpectedError]);

  useEffect(() => {
    void load();
  }, [load]);

  const startCreate = () => {
    setError('');
    setSuccessMsg('');
    if (showForm && editingId === null) {
      setShowForm(false);
      return;
    }
    resetForm();
    setShowForm(true);
  };

  const startEdit = (member: StaffMember) => {
    setError('');
    setSuccessMsg('');
    setEditingId(member.id);
    setEmployeeCode(member.employee_code);
    setFullNameAr(member.full_name_ar);
    setFullNameEn(member.full_name_en ?? '');
    setCadreCategory(member.cadre_category);
    setSpecializationAr(member.specialization_ar ?? '');
    setLicenseNumber(member.license_number ?? '');
    setEmploymentType(member.employment_type);
    setEmploymentStatus(member.employment_status);
    setPrimaryFacilityId(member.primary_facility_id ?? '');
    setPrivatePhone(member.private_phone ?? '');
    setPrivateEmail(member.private_email ?? '');
    setShowForm(true);
  };

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    setError('');
    setSuccessMsg('');

    const trimmedCode = employeeCode.trim();
    const trimmedNameAr = fullNameAr.trim();
    const trimmedEmail = privateEmail.trim();

    if (!trimmedCode || !trimmedNameAr) {
      setError(t.staff.validationRequiredFields);
      return;
    }

    if (!/^[A-Za-z0-9_-]+$/.test(trimmedCode)) {
      setError(t.staff.validationCodeFormat);
      return;
    }

    if (trimmedEmail && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(trimmedEmail)) {
      setError(t.staff.validationEmailFormat);
      return;
    }

    setSaving(true);
    try {
      const payload = {
        employee_code: employeeCode.trim(),
        full_name_ar: fullNameAr.trim(),
        full_name_en: fullNameEn.trim() || null,
        cadre_category: cadreCategory,
        specialization_ar: specializationAr.trim() || null,
        license_number: licenseNumber.trim() || null,
        employment_type: employmentType,
        employment_status: employmentStatus,
        primary_facility_id: primaryFacilityId === '' ? null : primaryFacilityId,
        private_phone: privatePhone.trim() || null,
        private_email: privateEmail.trim() || null,
      };

      if (editingId !== null) {
        await updateStaffMember(editingId, payload);
      } else {
        await createStaffMember(payload);
      }

      resetForm();
      setShowForm(false);
      setSuccessMsg(t.common.savedSuccess);
      await load();
    } catch (err) {
      setError(err instanceof Error ? err.message : t.common.unexpectedError);
    } finally {
      setSaving(false);
    }
  };

  const handleDelete = async (id: number) => {
    if (!window.confirm(t.common.confirmDelete)) return;
    setError('');
    setSuccessMsg('');
    try {
      await deleteStaffMember(id);
      await load();
    } catch (err) {
      setError(err instanceof Error ? err.message : t.common.unexpectedError);
    }
  };

  return (
    <div>
      <div className="section-header-row">
        <div>
          <h1 className="section-title" style={{ marginBottom: '0.25rem' }}>
            {t.staff.title}
          </h1>
          <p className="section-subtitle" style={{ marginBottom: 0 }}>
            {t.staff.subtitle}
          </p>
        </div>
        <div className="inline-actions">
          <Link className="btn btn-secondary btn-sm" to="/dashboard/assignments">
            {t.staff.assignmentsTitle}
          </Link>
          <button type="button" className="btn btn-primary btn-sm" onClick={startCreate}>
            {showForm && editingId === null ? t.common.cancel : t.staff.newStaff}
          </button>
        </div>
      </div>

      <div className="alert alert-info" role="note">
        {t.staff.noStaffNote}
      </div>

      {error && <div className="alert alert-danger">{error}</div>}
      {successMsg && <div className="alert alert-success">{successMsg}</div>}

      {showForm && (
        <form className="card" style={{ marginBottom: '1.25rem' }} onSubmit={handleSubmit} noValidate>
          <h3 style={{ marginTop: 0 }}>
            {editingId !== null ? t.staff.editStaff : t.staff.newStaff}
          </h3>
          <div className="grid grid-2">
            <div className="form-group">
              <label className="form-label" htmlFor="staff-code">
                {t.staff.employeeCode} *
              </label>
              <input
                id="staff-code"
                className="form-input"
                required
                value={employeeCode}
                onChange={(e) => setEmployeeCode(e.target.value)}
              />
            </div>
            <div className="form-group">
              <label className="form-label" htmlFor="staff-name-ar">
                {t.staff.fullNameAr} *
              </label>
              <input
                id="staff-name-ar"
                className="form-input"
                required
                value={fullNameAr}
                onChange={(e) => setFullNameAr(e.target.value)}
              />
            </div>
            <div className="form-group">
              <label className="form-label" htmlFor="staff-name-en">
                {t.staff.fullNameEn}
              </label>
              <input
                id="staff-name-en"
                className="form-input"
                value={fullNameEn}
                onChange={(e) => setFullNameEn(e.target.value)}
              />
            </div>
            <div className="form-group">
              <label className="form-label" htmlFor="staff-cadre">
                {t.staff.cadreCategory}
              </label>
              <select
                id="staff-cadre"
                className="form-select"
                value={cadreCategory}
                onChange={(e) => setCadreCategory(e.target.value as CadreCategory)}
              >
                {CADRE_CATEGORIES.map((c) => (
                  <option key={c} value={c}>
                    {t.enums.cadreCategories[c] ?? c}
                  </option>
                ))}
              </select>
            </div>
            <div className="form-group">
              <label className="form-label" htmlFor="staff-spec-ar">
                {t.staff.specializationAr}
              </label>
              <input
                id="staff-spec-ar"
                className="form-input"
                value={specializationAr}
                onChange={(e) => setSpecializationAr(e.target.value)}
              />
            </div>
            <div className="form-group">
              <label className="form-label" htmlFor="staff-license">
                {t.staff.licenseNumber}
              </label>
              <input
                id="staff-license"
                className="form-input"
                value={licenseNumber}
                onChange={(e) => setLicenseNumber(e.target.value)}
              />
            </div>
            <div className="form-group">
              <label className="form-label" htmlFor="staff-emp-type">
                {t.staff.employmentType}
              </label>
              <select
                id="staff-emp-type"
                className="form-select"
                value={employmentType}
                onChange={(e) => setEmploymentType(e.target.value as EmploymentType)}
              >
                {EMPLOYMENT_TYPES.map((et) => (
                  <option key={et} value={et}>
                    {t.enums.employmentTypes[et] ?? et}
                  </option>
                ))}
              </select>
            </div>
            <div className="form-group">
              <label className="form-label" htmlFor="staff-emp-status">
                {t.staff.employmentStatus}
              </label>
              <select
                id="staff-emp-status"
                className="form-select"
                value={employmentStatus}
                onChange={(e) => setEmploymentStatus(e.target.value as EmploymentStatus)}
              >
                {EMPLOYMENT_STATUSES.map((es) => (
                  <option key={es} value={es}>
                    {t.enums.employmentStatuses[es] ?? es}
                  </option>
                ))}
              </select>
            </div>
            <div className="form-group">
              <label className="form-label" htmlFor="staff-primary-fac">
                {t.staff.primaryFacility}
              </label>
              <select
                id="staff-primary-fac"
                className="form-select"
                value={primaryFacilityId}
                onChange={(e) =>
                  setPrimaryFacilityId(e.target.value ? Number(e.target.value) : '')
                }
              >
                <option value="">-</option>
                {facilities.map((f) => (
                  <option key={f.id} value={f.id}>
                    {language === 'ar' ? f.name_ar : f.name_en}
                  </option>
                ))}
              </select>
            </div>
            <div className="form-group">
              <label className="form-label" htmlFor="staff-private-phone">
                {t.staff.privatePhone}
              </label>
              <input
                id="staff-private-phone"
                className="form-input"
                value={privatePhone}
                onChange={(e) => setPrivatePhone(e.target.value)}
              />
            </div>
            <div className="form-group">
              <label className="form-label" htmlFor="staff-private-email">
                {t.staff.privateEmail}
              </label>
              <input
                id="staff-private-email"
                type="email"
                className="form-input"
                value={privateEmail}
                onChange={(e) => setPrivateEmail(e.target.value)}
              />
            </div>
          </div>
          <div className="inline-actions">
            <button type="submit" className="btn btn-primary btn-sm" disabled={saving}>
              {saving ? t.common.saving : t.common.save}
            </button>
            <button
              type="button"
              className="btn btn-secondary btn-sm"
              onClick={() => {
                resetForm();
                setShowForm(false);
              }}
            >
              {t.common.cancel}
            </button>
          </div>
        </form>
      )}

      <section className="card">
        <div className="filter-bar">
          <div className="form-group">
            <label className="form-label" htmlFor="staff-search-input">
              {t.common.search}
            </label>
            <input
              id="staff-search-input"
              className="form-input"
              value={search}
              onChange={(e) => {
                setSearch(e.target.value);
                setPage(1);
              }}
            />
          </div>
          <div className="form-group">
            <label className="form-label" htmlFor="staff-cadre-filter">
              {t.staff.cadreCategory}
            </label>
            <select
              id="staff-cadre-filter"
              className="form-select"
              value={cadre}
              onChange={(e) => {
                setCadre(e.target.value as CadreCategory | '');
                setPage(1);
              }}
            >
              <option value="">{t.common.all}</option>
              {CADRE_CATEGORIES.map((c) => (
                <option key={c} value={c}>
                  {t.enums.cadreCategories[c] ?? c}
                </option>
              ))}
            </select>
          </div>
        </div>

        {loading ? (
          <div>{t.common.loading}</div>
        ) : staff.length === 0 ? (
          <p>{t.common.noData}</p>
        ) : (
          <>
            <div className="table-responsive">
              <table className="data-table">
                <thead>
                  <tr>
                    <th>{t.staff.employeeCode}</th>
                    <th>{language === 'ar' ? t.staff.fullNameAr : t.staff.fullNameEn}</th>
                    <th>{t.staff.cadreCategory}</th>
                    <th>{t.staff.primaryFacility}</th>
                    <th>{t.staff.employmentStatus}</th>
                    <th>{t.staff.privatePhone}</th>
                    <th>{t.common.actions}</th>
                  </tr>
                </thead>
                <tbody>
                  {staff.map((member) => (
                    <tr key={member.id}>
                      <td>{member.employee_code}</td>
                      <td>
                        {language === 'ar'
                          ? member.full_name_ar
                          : member.full_name_en || member.full_name_ar}
                      </td>
                      <td>
                        {t.enums.cadreCategories[member.cadre_category] ?? member.cadre_category}
                      </td>
                      <td>
                        {member.primary_facility
                          ? language === 'ar'
                            ? member.primary_facility.name_ar
                            : member.primary_facility.name_en
                          : '-'}
                      </td>
                      <td>
                        {t.enums.employmentStatuses[member.employment_status] ??
                          member.employment_status}
                      </td>
                      <td>{member.private_phone || '-'}</td>
                      <td>
                        <div className="inline-actions">
                          <button
                            type="button"
                            className="btn btn-secondary btn-sm"
                            onClick={() => startEdit(member)}
                          >
                            {t.common.edit}
                          </button>
                          {isAdmin && (
                            <button
                              type="button"
                              className="btn btn-danger btn-sm"
                              onClick={() => void handleDelete(member.id)}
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

export default StaffListPage;
