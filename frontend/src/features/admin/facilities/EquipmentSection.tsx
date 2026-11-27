import React, { useCallback, useEffect, useState } from 'react';
import { Pagination } from '../../../components/Pagination';
import { useAuth } from '../../../contexts/AuthContext';
import { useI18n } from '../../../contexts/I18nContext';
import {
  createFacilityEquipment,
  deleteFacilityEquipment,
  fetchFacilityEquipment,
  updateFacilityEquipment,
} from '../../../services/facilityService';
import {
  EquipmentCategory,
  EquipmentCondition,
  FacilityDepartment,
  FacilityEquipment,
  PaginationMeta,
} from '../../../types/api';

const CATEGORIES: EquipmentCategory[] = [
  'DIAGNOSTIC',
  'SURGICAL',
  'LIFE_SUPPORT',
  'LABORATORY',
  'RADIOLOGY',
  'COLD_CHAIN',
  'POWER_WATER',
  'IT_COMMUNICATION',
  'OTHER',
];

const CONDITIONS: EquipmentCondition[] = ['NEW', 'GOOD', 'FAIR', 'NEEDS_REPAIR', 'OUT_OF_SERVICE'];

interface Props {
  facilityId: number;
  departments: FacilityDepartment[];
}

export const EquipmentSection: React.FC<Props> = ({ facilityId, departments }) => {
  const { t, language, formatNumber } = useI18n();
  const { user } = useAuth();
  const isAdmin = user?.role === 'SYSTEM_ADMIN';

  const [items, setItems] = useState<FacilityEquipment[]>([]);
  const [meta, setMeta] = useState<PaginationMeta | undefined>(undefined);
  const [page, setPage] = useState<number>(1);
  const [loading, setLoading] = useState<boolean>(true);
  const [saving, setSaving] = useState<boolean>(false);
  const [error, setError] = useState<string>('');
  const [successMsg, setSuccessMsg] = useState<string>('');
  const [showForm, setShowForm] = useState<boolean>(false);
  const [editingId, setEditingId] = useState<number | null>(null);

  const [nameAr, setNameAr] = useState('');
  const [nameEn, setNameEn] = useState('');
  const [assetCode, setAssetCode] = useState('');
  const [category, setCategory] = useState<EquipmentCategory>('DIAGNOSTIC');
  const [conditionStatus, setConditionStatus] = useState<EquipmentCondition>('GOOD');
  const [qtyTotal, setQtyTotal] = useState(1);
  const [qtyFunctional, setQtyFunctional] = useState(1);
  const [deptId, setDeptId] = useState<number | ''>('');
  const [manufacturer, setManufacturer] = useState('');
  const [lastInspectedAt, setLastInspectedAt] = useState('');

  const resetForm = () => {
    setEditingId(null);
    setNameAr('');
    setNameEn('');
    setAssetCode('');
    setCategory('DIAGNOSTIC');
    setConditionStatus('GOOD');
    setQtyTotal(1);
    setQtyFunctional(1);
    setDeptId('');
    setManufacturer('');
    setLastInspectedAt('');
  };

  const load = useCallback(async () => {
    setLoading(true);
    setError('');
    try {
      const res = await fetchFacilityEquipment(facilityId, { page, per_page: 10 });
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

  const startEdit = (item: FacilityEquipment) => {
    setError('');
    setSuccessMsg('');
    setEditingId(item.id);
    setNameAr(item.name_ar);
    setNameEn(item.name_en ?? '');
    setAssetCode(item.asset_code ?? '');
    setCategory(item.category);
    setConditionStatus(item.condition_status);
    setQtyTotal(item.quantity_total);
    setQtyFunctional(item.quantity_functional);
    setDeptId(item.facility_department_id ?? '');
    setManufacturer(item.manufacturer ?? '');
    setLastInspectedAt(item.last_inspected_at ?? '');
    setShowForm(true);
  };

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    setError('');
    setSuccessMsg('');

    const trimmedNameAr = nameAr.trim();
    const trimmedAssetCode = assetCode.trim();

    if (!trimmedNameAr) {
      setError(t.equipment.validationNameRequired);
      return;
    }

    if (trimmedAssetCode && !/^[A-Za-z0-9_-]+$/.test(trimmedAssetCode)) {
      setError(t.equipment.validationAssetCodeFormat);
      return;
    }

    if (qtyTotal < 1 || qtyFunctional < 0) {
      setError(t.equipment.validationQuantitiesMin);
      return;
    }

    if (qtyFunctional > qtyTotal) {
      setError(t.equipment.functionalExceedsTotal);
      return;
    }

    setSaving(true);
    try {
      const payload = {
        facility_department_id: deptId === '' ? null : deptId,
        asset_code: assetCode.trim() || null,
        name_ar: nameAr.trim(),
        name_en: nameEn.trim() || null,
        category,
        quantity_total: qtyTotal,
        quantity_functional: qtyFunctional,
        condition_status: conditionStatus,
        manufacturer: manufacturer.trim() || null,
        last_inspected_at: lastInspectedAt || null,
      };

      if (editingId !== null) {
        await updateFacilityEquipment(facilityId, editingId, payload);
      } else {
        await createFacilityEquipment(facilityId, payload);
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
      await deleteFacilityEquipment(facilityId, id);
      await load();
    } catch (err) {
      setError(err instanceof Error ? err.message : t.common.unexpectedError);
    }
  };

  return (
    <section className="card">
      <div className="section-header-row">
        <h3 style={{ margin: 0 }}>{t.equipment.title}</h3>
        <button type="button" className="btn btn-primary btn-sm" onClick={startCreate}>
          {showForm && editingId === null ? t.common.cancel : t.equipment.addEquipment}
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
            {editingId !== null ? t.equipment.editEquipment : t.equipment.addEquipment}
          </h4>
          <div className="grid grid-2">
            <div className="form-group">
              <label className="form-label" htmlFor="eq-name-ar">
                {t.equipment.nameAr} *
              </label>
              <input
                id="eq-name-ar"
                className="form-input"
                required
                value={nameAr}
                onChange={(e) => setNameAr(e.target.value)}
              />
            </div>
            <div className="form-group">
              <label className="form-label" htmlFor="eq-name-en">
                {t.equipment.nameEn}
              </label>
              <input
                id="eq-name-en"
                className="form-input"
                value={nameEn}
                onChange={(e) => setNameEn(e.target.value)}
              />
            </div>
            <div className="form-group">
              <label className="form-label" htmlFor="eq-asset-code">
                {t.equipment.assetCode}
              </label>
              <input
                id="eq-asset-code"
                className="form-input"
                value={assetCode}
                onChange={(e) => setAssetCode(e.target.value)}
              />
            </div>
            <div className="form-group">
              <label className="form-label" htmlFor="eq-dept">
                {t.equipment.departmentOptional}
              </label>
              <select
                id="eq-dept"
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
            <div className="form-group">
              <label className="form-label" htmlFor="eq-category">
                {t.equipment.category}
              </label>
              <select
                id="eq-category"
                className="form-select"
                value={category}
                onChange={(e) => setCategory(e.target.value as EquipmentCategory)}
              >
                {CATEGORIES.map((c) => (
                  <option key={c} value={c}>
                    {t.enums.equipmentCategories[c] ?? c}
                  </option>
                ))}
              </select>
            </div>
            <div className="form-group">
              <label className="form-label" htmlFor="eq-condition">
                {t.equipment.conditionStatus}
              </label>
              <select
                id="eq-condition"
                className="form-select"
                value={conditionStatus}
                onChange={(e) => setConditionStatus(e.target.value as EquipmentCondition)}
              >
                {CONDITIONS.map((c) => (
                  <option key={c} value={c}>
                    {t.enums.equipmentConditions[c] ?? c}
                  </option>
                ))}
              </select>
            </div>
            <div className="form-group">
              <label className="form-label" htmlFor="eq-qty-total">
                {t.equipment.quantityTotal}
              </label>
              <input
                id="eq-qty-total"
                type="number"
                min={1}
                className="form-input"
                value={qtyTotal}
                onChange={(e) => setQtyTotal(Number(e.target.value))}
              />
            </div>
            <div className="form-group">
              <label className="form-label" htmlFor="eq-qty-functional">
                {t.equipment.quantityFunctional}
              </label>
              <input
                id="eq-qty-functional"
                type="number"
                min={0}
                className="form-input"
                value={qtyFunctional}
                onChange={(e) => setQtyFunctional(Number(e.target.value))}
              />
            </div>
            <div className="form-group">
              <label className="form-label" htmlFor="eq-manufacturer">
                {t.equipment.manufacturer}
              </label>
              <input
                id="eq-manufacturer"
                className="form-input"
                value={manufacturer}
                onChange={(e) => setManufacturer(e.target.value)}
              />
            </div>
            <div className="form-group">
              <label className="form-label" htmlFor="eq-inspected">
                {t.equipment.lastInspectedAt}
              </label>
              <input
                id="eq-inspected"
                type="date"
                className="form-input"
                value={lastInspectedAt}
                onChange={(e) => setLastInspectedAt(e.target.value)}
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
                  <th>{t.equipment.assetCode}</th>
                  <th>{language === 'ar' ? t.equipment.nameAr : t.equipment.nameEn}</th>
                  <th>{t.equipment.category}</th>
                  <th>{t.equipment.quantityTotal}</th>
                  <th>{t.equipment.quantityFunctional}</th>
                  <th>{t.equipment.conditionStatus}</th>
                  <th>{t.common.actions}</th>
                </tr>
              </thead>
              <tbody>
                {items.map((item) => (
                  <tr key={item.id}>
                    <td>{item.asset_code || '-'}</td>
                    <td>{language === 'ar' ? item.name_ar : item.name_en || item.name_ar}</td>
                    <td>{t.enums.equipmentCategories[item.category] ?? item.category}</td>
                    <td>{formatNumber(item.quantity_total)}</td>
                    <td>{formatNumber(item.quantity_functional)}</td>
                    <td>
                      {t.enums.equipmentConditions[item.condition_status] ?? item.condition_status}
                    </td>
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
