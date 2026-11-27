import React, { useCallback, useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import { Pagination } from '../../../components/Pagination';
import { useI18n } from '../../../contexts/I18nContext';
import { fetchFacilities, fetchFacilityDepartments } from '../../../services/facilityService';
import {
  createStaffAssignment,
  endStaffAssignment,
  fetchStaffAssignments,
  fetchStaffList,
} from '../../../services/staffService';
import {
  FacilityDepartment,
  HealthFacility,
  PaginationMeta,
  StaffAssignment,
  StaffMember,
} from '../../../types/api';

export const AssignmentsPage: React.FC = () => {
  const { t, language } = useI18n();

  const [assignments, setAssignments] = useState<StaffAssignment[]>([]);
  const [staff, setStaff] = useState<StaffMember[]>([]);
  const [facilities, setFacilities] = useState<HealthFacility[]>([]);
  const [departments, setDepartments] = useState<FacilityDepartment[]>([]);
  const [meta, setMeta] = useState<PaginationMeta | undefined>(undefined);
  const [page, setPage] = useState<number>(1);
  const [currentOnly, setCurrentOnly] = useState<boolean>(false);
  const [loading, setLoading] = useState<boolean>(true);
  const [error, setError] = useState<string>('');
  const [showForm, setShowForm] = useState<boolean>(false);

  const [staffMemberId, setStaffMemberId] = useState<number>(0);
  const [facilityId, setFacilityId] = useState<number>(0);
  const [facilityDeptId, setFacilityDeptId] = useState<number | ''>('');
  const [roleAr, setRoleAr] = useState('');
  const [roleEn, setRoleEn] = useState('');
  const [startDate, setStartDate] = useState(new Date().toISOString().slice(0, 10));

  const load = useCallback(async () => {
    setLoading(true);
    setError('');
    try {
      const [assignRes, staffRes, facRes] = await Promise.all([
        fetchStaffAssignments({
          page,
          per_page: 15,
          is_current: currentOnly ? true : undefined,
        }),
        fetchStaffList({ per_page: 100 }),
        fetchFacilities({ per_page: 100 }),
      ]);
      setAssignments(Array.isArray(assignRes.data) ? assignRes.data : []);
      setMeta(assignRes.meta);
      const staffList = Array.isArray(staffRes.data) ? staffRes.data : [];
      const facList = Array.isArray(facRes.data) ? facRes.data : [];
      setStaff(staffList);
      setFacilities(facList);
      if (!staffMemberId && staffList.length > 0) setStaffMemberId(staffList[0].id);
      if (!facilityId && facList.length > 0) setFacilityId(facList[0].id);
    } catch (err) {
      setError(err instanceof Error ? err.message : t.common.unexpectedError);
    } finally {
      setLoading(false);
    }
  }, [page, currentOnly, staffMemberId, facilityId, t.common.unexpectedError]);

  useEffect(() => {
    void load();
  }, [load]);

  useEffect(() => {
    if (!facilityId) {
      setDepartments([]);
      return;
    }
    fetchFacilityDepartments(facilityId)
      .then((depts) => setDepartments(depts))
      .catch(() => setDepartments([]));
  }, [facilityId]);

  const handleCreate = async (e: React.FormEvent) => {
    e.preventDefault();
    setError('');
    try {
      await createStaffAssignment({
        staff_member_id: staffMemberId,
        facility_id: facilityId,
        facility_department_id: facilityDeptId === '' ? null : facilityDeptId,
        assignment_role_ar: roleAr,
        assignment_role_en: roleEn || null,
        start_date: startDate,
      });
      setRoleAr('');
      setRoleEn('');
      setFacilityDeptId('');
      setShowForm(false);
      await load();
    } catch (err) {
      setError(err instanceof Error ? err.message : t.common.unexpectedError);
    }
  };

  const handleEnd = async (id: number) => {
    const today = new Date().toISOString().slice(0, 10);
    try {
      await endStaffAssignment(id, { end_date: today, status: 'COMPLETED' });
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
            {t.staff.assignmentsTitle}
          </h1>
          <p className="section-subtitle" style={{ marginBottom: 0 }}>
            {t.staff.assignmentsSubtitle}
          </p>
        </div>
        <div className="inline-actions">
          <Link className="btn btn-secondary btn-sm" to="/dashboard/staff">
            {t.staff.title}
          </Link>
          <button
            type="button"
            className="btn btn-primary btn-sm"
            onClick={() => setShowForm((v) => !v)}
          >
            {showForm ? t.common.cancel : t.staff.newAssignment}
          </button>
        </div>
      </div>

      {error && <div className="alert alert-danger">{error}</div>}

      {showForm && (
        <form className="card" style={{ marginBottom: '1.25rem' }} onSubmit={handleCreate}>
          <div className="grid grid-2">
            <div className="form-group">
              <label className="form-label">{t.staff.title} *</label>
              <select
                className="form-select"
                value={staffMemberId}
                onChange={(e) => setStaffMemberId(Number(e.target.value))}
              >
                {staff.map((m) => (
                  <option key={m.id} value={m.id}>
                    {m.employee_code} — {language === 'ar' ? m.full_name_ar : m.full_name_en || m.full_name_ar}
                  </option>
                ))}
              </select>
            </div>
            <div className="form-group">
              <label className="form-label">{t.facilities.locality} / {t.nav.facilitiesManagement} *</label>
              <select
                className="form-select"
                value={facilityId}
                onChange={(e) => {
                  setFacilityId(Number(e.target.value));
                  setFacilityDeptId('');
                }}
              >
                {facilities.map((f) => (
                  <option key={f.id} value={f.id}>
                    {language === 'ar' ? f.name_ar : f.name_en}
                  </option>
                ))}
              </select>
            </div>
            <div className="form-group">
              <label className="form-label">{t.staff.departmentOptional}</label>
              <select
                className="form-select"
                value={facilityDeptId}
                onChange={(e) =>
                  setFacilityDeptId(e.target.value ? Number(e.target.value) : '')
                }
              >
                <option value="">-</option>
                {departments.map((d) => (
                  <option key={d.id} value={d.id}>
                    {d.department_catalog
                      ? language === 'ar'
                        ? d.department_catalog.name_ar
                        : d.department_catalog.name_en
                      : d.id}
                  </option>
                ))}
              </select>
            </div>
            <div className="form-group">
              <label className="form-label">{t.staff.startDate} *</label>
              <input
                type="date"
                className="form-input"
                required
                value={startDate}
                onChange={(e) => setStartDate(e.target.value)}
              />
            </div>
            <div className="form-group">
              <label className="form-label">{t.staff.assignmentRoleAr} *</label>
              <input
                className="form-input"
                required
                value={roleAr}
                onChange={(e) => setRoleAr(e.target.value)}
              />
            </div>
            <div className="form-group">
              <label className="form-label">{t.staff.assignmentRoleEn}</label>
              <input
                className="form-input"
                value={roleEn}
                onChange={(e) => setRoleEn(e.target.value)}
              />
            </div>
          </div>
          <button type="submit" className="btn btn-primary btn-sm">
            {t.common.save}
          </button>
        </form>
      )}

      <section className="card">
        <div className="form-group">
          <label style={{ display: 'flex', alignItems: 'center', gap: '0.5rem', cursor: 'pointer' }}>
            <input
              type="checkbox"
              checked={currentOnly}
              onChange={(e) => {
                setCurrentOnly(e.target.checked);
                setPage(1);
              }}
            />
            <span>{t.staff.currentOnly}</span>
          </label>
        </div>

        {loading ? (
          <div>{t.common.loading}</div>
        ) : assignments.length === 0 ? (
          <p>{t.common.noData}</p>
        ) : (
          <>
            <div className="table-responsive">
              <table className="data-table">
                <thead>
                  <tr>
                    <th>{t.staff.title}</th>
                    <th>{t.nav.facilitiesManagement}</th>
                    <th>{t.staff.assignmentRoleAr}</th>
                    <th>{t.staff.startDate}</th>
                    <th>{t.staff.endDate}</th>
                    <th>{t.staff.status}</th>
                    <th>{t.common.actions}</th>
                  </tr>
                </thead>
                <tbody>
                  {assignments.map((a) => (
                    <tr key={a.id}>
                      <td>
                        {a.staff_member
                          ? language === 'ar'
                            ? a.staff_member.full_name_ar
                            : a.staff_member.full_name_en || a.staff_member.full_name_ar
                          : a.staff_member_id}
                      </td>
                      <td>
                        {a.facility
                          ? language === 'ar'
                            ? a.facility.name_ar
                            : a.facility.name_en
                          : a.facility_id}
                      </td>
                      <td>
                        {language === 'ar'
                          ? a.assignment_role_ar
                          : a.assignment_role_en || a.assignment_role_ar}
                      </td>
                      <td>{a.start_date}</td>
                      <td>{a.end_date || '-'}</td>
                      <td>
                        <span
                          className={`badge ${a.is_current ? 'badge-success' : 'badge-neutral'}`}
                        >
                          {t.enums.assignmentStatuses[a.status] ?? a.status}
                        </span>
                      </td>
                      <td>
                        {a.is_current && (
                          <button
                            type="button"
                            className="btn btn-secondary btn-sm"
                            onClick={() => void handleEnd(a.id)}
                          >
                            {t.staff.endAssignment}
                          </button>
                        )}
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

export default AssignmentsPage;
