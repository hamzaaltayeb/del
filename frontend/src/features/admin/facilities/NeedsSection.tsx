import React, { useCallback, useEffect, useState } from 'react';
import { Pagination } from '../../../components/Pagination';
import { useAuth } from '../../../contexts/AuthContext';
import { useI18n } from '../../../contexts/I18nContext';
import {
  createFacilityNeed,
  deleteFacilityNeed,
  fetchFacilityNeeds,
  updateFacilityNeed,
} from '../../../services/facilityService';
import {
  FacilityDepartment,
  FacilityNeed,
  NeedCategory,
  NeedPriority,
  NeedStatus,
  PaginationMeta,
} from '../../../types/api';

const NEED_CATEGORIES: NeedCategory[] = [
  'EQUIPMENT',
  'STAFFING',
  'INFRASTRUCTURE',
  'POWER_WATER',
  'MEDICAL_SUPPLIES',
  'TRANSPORT',
  'OTHER',
];

const NEED_PRIORITIES: NeedPriority[] = ['LOW', 'MEDIUM', 'HIGH', 'CRITICAL'];
const NEED_STATUSES: NeedStatus[] = [
  'OPEN',
  'UNDER_REVIEW',
  'APPROVED',
  'FULFILLED',
  'DEFERRED',
  'CANCELLED',
];

interface Props {
  facilityId: number;
  departments: FacilityDepartment[];
}

export const NeedsSection: React.FC<Props> = ({ facilityId, departments }) => {
  const { t, language, formatNumber } = useI18n();
  const { user } = useAuth();
  const isAdmin = user?.role === 'SYSTEM_ADMIN';

  const [items, setItems] = useState<FacilityNeed[]>([]);
  const [meta, setMeta] = useState<PaginationMeta | undefined>(undefined);
  const [page, setPage] = useState<number>(1);
  const [loading, setLoading] = useState<boolean>(true);
  const [saving, setSaving] = useState<boolean>(false);
  const [error, setError] = useState<string>('');
  const [successMsg, setSuccessMsg] = useState<string>('');
  const [showForm, setShowForm] = useState<boolean>(false);
  const [editingId, setEditingId] = useState<number | null>(null);

  const [category, setCategory] = useState<NeedCategory>('EQUIPMENT');
  const [titleAr, setTitleAr] = useState('');
  const [titleEn, setTitleEn] = useState('');
  const [description, setDescription] = useState('');
  const [priority, setPriority] = useState<NeedPriority>('HIGH');
  const [status, setStatus] = useState<NeedStatus>('OPEN');
  const [requestedQuantity, setRequestedQuantity] = useState(1);
  const [unitLabel, setUnitLabel] = useState('');
  const [reportedDate, setReportedDate] = useState(new Date().toISOString().slice(0, 10));
  const [targetDate, setTargetDate] = useState('');
  const [deptId, setDeptId] = useState<number | ''>('');
  const [internalNotes, setInternalNotes] = useState('');

  const resetForm = () => {
    setEditingId(null);
    setCategory('EQUIPMENT');
    setTitleAr('');
    setTitleEn('');
    setDescription('');
    setPriority('HIGH');
    setStatus('OPEN');
    setRequestedQuantity(1);
    setUnitLabel('');
    setReportedDate(new Date().toISOString().slice(0, 10));
    setTargetDate('');
    setDeptId('');
    setInternalNotes('');
  };

  const load = useCallback(async () => {
    setLoading(true);
    setError('');
    try {
      const res = await fetchFacilityNeeds(facilityId, { page, per_page: 10 });
      setItems(Array.isArray(res.data) ? res.data : []);
      setMeta(res.meta);
    } catch (err) {
      setError(err instanceof Error ? err.message : t.common.unexpectedError);
    } finally {
      setLoading(false);
    }
  }, [facilityId, page, t.common.unexpectedError]);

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

  const startEdit = (item: FacilityNeed) => {
    setError('');
    setSuccessMsg('');
    setEditingId(item.id);
    setCategory(item.category);
    setTitleAr(item.title_ar);
    setTitleEn(item.title_en ?? '');
    setDescription(item.description);
    setPriority(item.priority);
    setStatus(item.status);
    setRequestedQuantity(item.requested_quantity);
    setUnitLabel(item.unit_label ?? '');
    setReportedDate(item.reported_date);
    setTargetDate(item.target_date ?? '');
    setDeptId(item.facility_department_id ?? '');
    setInternalNotes(item.internal_notes ?? '');
    setShowForm(true);
  };

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    setError('');
    setSuccessMsg('');

    if (!titleAr.trim() || !description.trim() || !reportedDate) {
      setError(t.needs.validationRequiredFields);
      return;
    }

    if (requestedQuantity < 1) {
      setError(t.needs.validationQuantityMin);
      return;
    }

    if (targetDate && reportedDate && targetDate < reportedDate) {
      setError(t.needs.validationTargetBeforeReported);
      return;
    }

    setSaving(true);
    try {
      const payload = {
        facility_department_id: deptId === '' ? null : deptId,
        category,
        title_ar: titleAr.trim(),
        title_en: titleEn.trim() || null,
        description: description.trim(),
        priority,
        status,
        requested_quantity: requestedQuantity,
        unit_label: unitLabel.trim() || null,
        reported_date: reportedDate,
        target_date: targetDate || null,
        internal_notes: internalNotes.trim() || null,
      };

      if (editingId !== null) {
        await updateFacilityNeed(facilityId, editingId, payload);
      } else {
        await createFacilityNeed(facilityId, payload);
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

  const handleDelete = async (needId: number) => {
    if (!window.confirm(t.common.confirmDelete)) return;
    setError('');
    setSuccessMsg('');
    try {
      await deleteFacilityNeed(facilityId, needId);
      await load();
    } catch (err) {
      setError(err instanceof Error ? err.message : t.common.unexpectedError);
    }
  };

  return (
    <section className="card">
      <div className="section-header-row">
        <h3 style={{ margin: 0 }}>{t.needs.title}</h3>
        <button type="button" className="btn btn-primary btn-sm" onClick={startCreate}>
          {showForm && editingId === null ? t.common.cancel : t.needs.addNeed}
        </button>
      </div>

      {error && <div className="alert alert-danger">{error}</div>}
      {successMsg && <div className="alert alert-success">{successMsg}</div>}

      {showForm && (
        <form
          onSubmit={handleSubmit}
          noValidate
          style={{
            marginBottom: '1.25rem',
            padding: '1rem',
            backgroundColor: 'var(--color-bg)',
            borderRadius: 'var(--radius-sm)',
          }}
        >
          <h4 style={{ marginTop: 0 }}>
            {editingId !== null ? t.needs.editNeed : t.needs.addNeed}
          </h4>
          <div className="grid grid-2">
            <div className="form-group">
              <label className="form-label" htmlFor="need-title-ar">
                {t.needs.titleAr} *
              </label>
              <input
                id="need-title-ar"
                className="form-input"
                required
                value={titleAr}
                onChange={(e) => setTitleAr(e.target.value)}
              />
            </div>
            <div className="form-group">
              <label className="form-label" htmlFor="need-title-en">
                {t.needs.titleEn}
              </label>
              <input
                id="need-title-en"
                className="form-input"
                value={titleEn}
                onChange={(e) => setTitleEn(e.target.value)}
              />
            </div>
            <div className="form-group">
              <label className="form-label" htmlFor="need-category">
                {t.needs.category}
              </label>
              <select
                id="need-category"
                className="form-select"
                value={category}
                onChange={(e) => setCategory(e.target.value as NeedCategory)}
              >
                {NEED_CATEGORIES.map((c) => (
                  <option key={c} value={c}>
                    {t.enums.needCategories[c] ?? c}
                  </option>
                ))}
              </select>
            </div>
            <div className="form-group">
              <label className="form-label" htmlFor="need-priority">
                {t.needs.priority}
              </label>
              <select
                id="need-priority"
                className="form-select"
                value={priority}
                onChange={(e) => setPriority(e.target.value as NeedPriority)}
              >
                {NEED_PRIORITIES.map((p) => (
                  <option key={p} value={p}>
                    {t.enums.needPriorities[p] ?? p}
                  </option>
                ))}
              </select>
            </div>
            {editingId !== null && (
              <div className="form-group">
                <label className="form-label" htmlFor="need-status">
                  {t.needs.status}
                </label>
                <select
                  id="need-status"
                  className="form-select"
                  value={status}
                  onChange={(e) => setStatus(e.target.value as NeedStatus)}
                >
                  {NEED_STATUSES.map((s) => (
                    <option key={s} value={s}>
                      {t.enums.needStatuses[s] ?? s}
                    </option>
                  ))}
                </select>
              </div>
            )}
            <div className="form-group">
              <label className="form-label" htmlFor="need-quantity">
                {t.needs.requestedQuantity}
              </label>
              <input
                id="need-quantity"
                type="number"
                min={1}
                className="form-input"
                value={requestedQuantity}
                onChange={(e) => setRequestedQuantity(Number(e.target.value))}
              />
            </div>
            <div className="form-group">
              <label className="form-label" htmlFor="need-unit">
                {t.needs.unitLabel}
              </label>
              <input
                id="need-unit"
                className="form-input"
                value={unitLabel}
                onChange={(e) => setUnitLabel(e.target.value)}
              />
            </div>
            <div className="form-group">
              <label className="form-label" htmlFor="need-reported-date">
                {t.needs.reportedDate} *
              </label>
              <input
                id="need-reported-date"
                type="date"
                className="form-input"
                required
                value={reportedDate}
                onChange={(e) => setReportedDate(e.target.value)}
              />
            </div>
            <div className="form-group">
              <label className="form-label" htmlFor="need-target-date">
                {t.needs.targetDate}
              </label>
              <input
                id="need-target-date"
                type="date"
                className="form-input"
                value={targetDate}
                onChange={(e) => setTargetDate(e.target.value)}
              />
            </div>
            <div className="form-group">
              <label className="form-label" htmlFor="need-dept">
                {t.equipment.departmentOptional}
              </label>
              <select
                id="need-dept"
                className="form-select"
                value={deptId}
                onChange={(e) => setDeptId(e.target.value ? Number(e.target.value) : '')}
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
          </div>
          <div className="form-group">
            <label className="form-label" htmlFor="need-description">
              {t.needs.description} *
            </label>
            <textarea
              id="need-description"
              className="form-textarea"
              rows={3}
              required
              value={description}
              onChange={(e) => setDescription(e.target.value)}
            />
          </div>
          <div className="form-group">
            <label className="form-label" htmlFor="need-notes">
              {t.needs.internalNotes}
            </label>
            <textarea
              id="need-notes"
              className="form-textarea"
              rows={2}
              value={internalNotes}
              onChange={(e) => setInternalNotes(e.target.value)}
            />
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

      {loading ? (
        <div>{t.common.loading}</div>
      ) : items.length === 0 ? (
        <p>{t.common.noData}</p>
      ) : (
        <>
          <div className="table-responsive">
            <table className="data-table">
              <thead>
                <tr>
                  <th>{language === 'ar' ? t.needs.titleAr : t.needs.titleEn}</th>
                  <th>{t.needs.category}</th>
                  <th>{t.needs.priority}</th>
                  <th>{t.needs.requestedQuantity}</th>
                  <th>{t.needs.status}</th>
                  <th>{t.needs.reportedDate}</th>
                  <th>{t.common.actions}</th>
                </tr>
              </thead>
              <tbody>
                {items.map((item) => (
                  <tr key={item.id}>
                    <td>{language === 'ar' ? item.title_ar : item.title_en || item.title_ar}</td>
                    <td>{t.enums.needCategories[item.category] ?? item.category}</td>
                    <td>
                      <span
                        className={`badge ${
                          item.priority === 'CRITICAL'
                            ? 'badge-danger'
                            : item.priority === 'HIGH'
                              ? 'badge-warning'
                              : 'badge-neutral'
                        }`}
                      >
                        {t.enums.needPriorities[item.priority] ?? item.priority}
                      </span>
                    </td>
                    <td>
                      {formatNumber(item.requested_quantity)} {item.unit_label || ''}
                    </td>
                    <td>{t.enums.needStatuses[item.status] ?? item.status}</td>
                    <td>{item.reported_date}</td>
                    <td>
                      <div className="inline-actions">
                        <button
                          type="button"
                          className="btn btn-secondary btn-sm"
                          onClick={() => startEdit(item)}
                        >
                          {t.common.edit}
                        </button>
                        {isAdmin && (
                          <button
                            type="button"
                            className="btn btn-danger btn-sm"
                            onClick={() => void handleDelete(item.id)}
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
  );
};
