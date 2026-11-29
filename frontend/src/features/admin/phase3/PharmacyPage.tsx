import React, { useCallback, useEffect, useState } from 'react';
import { LoadingState } from '../../../components/LoadingState';
import { Pagination } from '../../../components/Pagination';
import { useAuth } from '../../../contexts/AuthContext';
import { useI18n } from '../../../contexts/I18nContext';
import { fetchFacilityDepartments, fetchFacilities } from '../../../services/facilityService';
import {
  createMedicineCatalog,
  getInventoryAlerts,
  issueStockFefo,
  listInventoryBatches,
  listWarehouses,
  receiveInventoryBatch,
  recordBatchMovement,
} from '../../../services/phase3Service';
import { fetchMedicines } from '../../../services/referenceService';
import {
  FacilityDepartment,
  HealthFacility,
  InventoryAlertsResponse,
  InventoryBatch,
  MedicineReference,
  PaginationMeta,
  StockMovementType,
  Warehouse,
} from '../../../types/api';

type PharmacyTab = 'batches' | 'receive' | 'issue' | 'alerts' | 'catalog';

export const PharmacyPage: React.FC = () => {
  const { t, language } = useI18n();
  const { user } = useAuth();
  const isAdmin = user?.role === 'SYSTEM_ADMIN';

  const [tab, setTab] = useState<PharmacyTab>('batches');
  const [warehouses, setWarehouses] = useState<Warehouse[]>([]);
  const [medicines, setMedicines] = useState<MedicineReference[]>([]);
  const [facilities, setFacilities] = useState<HealthFacility[]>([]);
  const [facilityDepts, setFacilityDepts] = useState<FacilityDepartment[]>([]);

  const [batches, setBatches] = useState<InventoryBatch[]>([]);
  const [meta, setMeta] = useState<PaginationMeta | null>(null);
  const [page, setPage] = useState(1);
  const [filterWarehouseId, setFilterWarehouseId] = useState<number | ''>('');
  const [filterExpiry, setFilterExpiry] = useState('');
  const [filterLowStockOnly, setFilterLowStockOnly] = useState(false);
  const [searchQ, setSearchQ] = useState('');

  const [alerts, setAlerts] = useState<InventoryAlertsResponse | null>(null);
  const [loadingAlerts, setLoadingAlerts] = useState(false);
  const [loading, setLoading] = useState(true);
  const [saving, setSaving] = useState(false);
  const [error, setError] = useState('');
  const [successMsg, setSuccessMsg] = useState('');

  // Receive batch form
  const [rcvWarehouseId, setRcvWarehouseId] = useState<number | ''>('');
  const [rcvMedicineId, setRcvMedicineId] = useState<number | ''>('');
  const [rcvBatchNo, setRcvBatchNo] = useState('');
  const [rcvUnit, setRcvUnit] = useState('BOX');
  const [rcvQty, setRcvQty] = useState(10);
  const [rcvThreshold, setRcvThreshold] = useState(5);
  const [rcvMfgDate, setRcvMfgDate] = useState('');
  const [rcvExpDate, setRcvExpDate] = useState('');
  const [rcvSupplier, setRcvSupplier] = useState('');
  const [rcvLocation, setRcvLocation] = useState('');

  // FEFO issue form
  const [issWarehouseId, setIssWarehouseId] = useState<number | ''>('');
  const [issMedicineId, setIssMedicineId] = useState<number | ''>('');
  const [issQty, setIssQty] = useState(1);
  const [issDestFacilityId, setIssDestFacilityId] = useState<number | ''>('');
  const [issDestDeptId, setIssDestDeptId] = useState<number | ''>('');
  const [issReason, setIssReason] = useState('');
  const [issAllowExpired, setIssAllowExpired] = useState(false);
  const [issAllowCrossFacilityEmergency, setIssAllowCrossFacilityEmergency] = useState(false);
  const [fefoResult, setFefoResult] = useState<Array<{
    batch_id: number;
    batch_number: string;
    expiry_date: string | null;
    quantity_issued: number;
    balance_after: number;
  }> | null>(null);

  // Batch movement inline editor
  const [movementBatch, setMovementBatch] = useState<InventoryBatch | null>(null);
  const [movementType, setMovementType] = useState<
    Extract<StockMovementType, 'RETURN' | 'ADJUSTMENT' | 'LOSS_DAMAGE' | 'EXPIRY_DISPOSAL'>
  >('LOSS_DAMAGE');
  const [movementQty, setMovementQty] = useState(1);
  const [movementReason, setMovementReason] = useState('');

  // Extend medicine catalog form
  const [medCode, setMedCode] = useState('');
  const [medNameAr, setMedNameAr] = useState('');
  const [medNameEn, setMedNameEn] = useState('');
  const [medForm, setMedForm] = useState('Tablet');
  const [medStrength, setMedStrength] = useState('');

  const loadBootstrap = useCallback(async () => {
    try {
      const [whRes, medRes, facRes] = await Promise.all([
        listWarehouses({ per_page: 100 }),
        fetchMedicines(),
        fetchFacilities({ per_page: 100 }),
      ]);
      setWarehouses(whRes.data);
      setMedicines(medRes);
      setFacilities(facRes.data);
    } catch (err) {
      setError(err instanceof Error ? err.message : t.common.unexpectedError);
    }
  }, [t.common.unexpectedError]);

  const loadBatches = useCallback(async () => {
    setLoading(true);
    setError('');
    try {
      const res = await listInventoryBatches({
        page,
        per_page: 15,
        item_type: 'MEDICINE',
        warehouse_id: filterWarehouseId,
        expiry_status: filterExpiry || undefined,
        low_stock_only: filterLowStockOnly || undefined,
        q: searchQ || undefined,
      });
      setBatches(res.data);
      setMeta(res.meta ?? null);
    } catch (err) {
      setError(err instanceof Error ? err.message : t.common.unexpectedError);
    } finally {
      setLoading(false);
    }
  }, [page, filterWarehouseId, filterExpiry, filterLowStockOnly, searchQ, t.common.unexpectedError]);

  const loadAlerts = useCallback(async () => {
    setLoadingAlerts(true);
    try {
      const data = await getInventoryAlerts({
        warehouse_id: filterWarehouseId,
        item_type: 'MEDICINE',
        days: 90,
      });
      setAlerts(data);
    } catch (err) {
      setError(err instanceof Error ? err.message : t.common.unexpectedError);
    } finally {
      setLoadingAlerts(false);
    }
  }, [filterWarehouseId, t.common.unexpectedError]);

  useEffect(() => {
    void loadBootstrap();
  }, [loadBootstrap]);

  useEffect(() => {
    void loadBatches();
  }, [loadBatches]);

  useEffect(() => {
    if (tab === 'alerts') {
      void loadAlerts();
    }
  }, [tab, loadAlerts]);

  useEffect(() => {
    if (issDestFacilityId === '') {
      setFacilityDepts([]);
      setIssDestDeptId('');
      return;
    }
    void fetchFacilityDepartments(Number(issDestFacilityId))
      .then((depts) => setFacilityDepts(depts))
      .catch(() => setFacilityDepts([]));
  }, [issDestFacilityId]);

  const handleReceive = async (e: React.FormEvent) => {
    e.preventDefault();
    setError('');
    setSuccessMsg('');

    if (rcvWarehouseId === '' || rcvMedicineId === '' || !rcvBatchNo.trim() || rcvQty <= 0) {
      setError(t.phase3.pharmacy.validationReceive);
      return;
    }
    if (rcvMfgDate && rcvExpDate && rcvExpDate < rcvMfgDate) {
      setError(t.phase3.pharmacy.validationDates);
      return;
    }

    setSaving(true);
    try {
      await receiveInventoryBatch({
        warehouse_id: Number(rcvWarehouseId),
        item_type: 'MEDICINE',
        medicine_catalog_id: Number(rcvMedicineId),
        batch_number: rcvBatchNo.trim(),
        unit_of_measure: rcvUnit.trim() || 'UNIT',
        quantity_received: rcvQty,
        low_stock_threshold: rcvThreshold,
        manufacturing_date: rcvMfgDate || null,
        expiry_date: rcvExpDate || null,
        supplier_name: rcvSupplier.trim() || null,
        storage_location: rcvLocation.trim() || null,
      });
      setRcvBatchNo('');
      setSuccessMsg(t.common.savedSuccess);
      setTab('batches');
      await loadBatches();
    } catch (err) {
      setError(err instanceof Error ? err.message : t.common.unexpectedError);
    } finally {
      setSaving(false);
    }
  };

  const handleIssueFefo = async (e: React.FormEvent) => {
    e.preventDefault();
    setError('');
    setSuccessMsg('');
    setFefoResult(null);

    if (issWarehouseId === '' || issMedicineId === '' || issQty <= 0) {
      setError(t.phase3.pharmacy.validationIssue);
      return;
    }

    setSaving(true);
    try {
      const result = await issueStockFefo({
        warehouse_id: Number(issWarehouseId),
        item_type: 'MEDICINE',
        medicine_catalog_id: Number(issMedicineId),
        quantity: issQty,
        destination_facility_id: issDestFacilityId === '' ? null : Number(issDestFacilityId),
        destination_department_id: issDestDeptId === '' ? null : Number(issDestDeptId),
        reason: issReason.trim() || null,
        allow_expired_exception: isAdmin && issAllowExpired,
        allow_cross_facility_emergency: isAdmin && issAllowCrossFacilityEmergency,
      });
      setFefoResult(result.allocations);
      setIssAllowCrossFacilityEmergency(false);
      setSuccessMsg(`${t.common.savedSuccess} (${result.reference_code})`);
      await loadBatches();
    } catch (err) {
      setError(err instanceof Error ? err.message : t.common.unexpectedError);
    } finally {
      setSaving(false);
    }
  };

  const handleRecordMovement = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!movementBatch || !movementReason.trim()) return;
    setError('');
    setSuccessMsg('');
    setSaving(true);
    try {
      await recordBatchMovement(movementBatch.id, {
        movement_type: movementType,
        quantity: movementQty,
        reason: movementReason.trim(),
      });
      setMovementBatch(null);
      setMovementReason('');
      setSuccessMsg(t.common.savedSuccess);
      await loadBatches();
    } catch (err) {
      setError(err instanceof Error ? err.message : t.common.unexpectedError);
    } finally {
      setSaving(false);
    }
  };

  const handleAddMedicine = async (e: React.FormEvent) => {
    e.preventDefault();
    setError('');
    setSuccessMsg('');
    if (!medCode.trim() || !medNameAr.trim() || !medNameEn.trim() || !medStrength.trim()) {
      setError(t.facilities.validationRequiredFields);
      return;
    }
    setSaving(true);
    try {
      await createMedicineCatalog({
        code: medCode.trim(),
        generic_name_ar: medNameAr.trim(),
        generic_name_en: medNameEn.trim(),
        dosage_form: medForm.trim(),
        strength: medStrength.trim(),
      });
      setMedCode('');
      setMedNameAr('');
      setMedNameEn('');
      setMedStrength('');
      setSuccessMsg(t.common.savedSuccess);
      const updated = await fetchMedicines();
      setMedicines(updated);
    } catch (err) {
      setError(err instanceof Error ? err.message : t.common.unexpectedError);
    } finally {
      setSaving(false);
    }
  };

  const selectedIssWarehouse = warehouses.find((w) => w.id === Number(issWarehouseId)) ?? null;
  const isCrossFacilityIssue = Boolean(
    selectedIssWarehouse?.facility_id &&
      issDestFacilityId !== '' &&
      Number(issDestFacilityId) !== selectedIssWarehouse.facility_id
  );

  return (
    <div className="page-stack">
      <div className="section-header-row">
        <div>
          <h1 className="page-title">{t.phase3.pharmacy.title}</h1>
          <p className="page-subtitle">{t.phase3.pharmacy.subtitle}</p>
        </div>
      </div>

      <div className="tabs-bar">
        {(['batches', 'receive', 'issue', 'alerts', 'catalog'] as PharmacyTab[]).map((key) => (
          <button
            key={key}
            type="button"
            className={`tab-btn${tab === key ? ' active' : ''}`}
            onClick={() => setTab(key)}
          >
            {
              {
                batches: t.phase3.pharmacy.batchesTab,
                receive: t.phase3.pharmacy.receiveTab,
                issue: t.phase3.pharmacy.issueFefoTab,
                alerts: t.phase3.pharmacy.alertsTab,
                catalog: t.phase3.pharmacy.catalogTab,
              }[key]
            }
          </button>
        ))}
      </div>

      {error && <div className="alert alert-danger">{error}</div>}
      {successMsg && <div className="alert alert-success">{successMsg}</div>}

      {tab === 'batches' && (
        <section className="card">
          <div className="filter-bar">
            <input
              type="search"
              className="form-input"
              value={searchQ}
              onChange={(e) => {
                setSearchQ(e.target.value);
                setPage(1);
              }}
              placeholder={t.facilities.searchPlaceholder}
            />
            <select
              className="form-input"
              value={filterWarehouseId}
              onChange={(e) => {
                setFilterWarehouseId(e.target.value ? Number(e.target.value) : '');
                setPage(1);
              }}
            >
              <option value="">{t.common.all}</option>
              {warehouses.map((w) => (
                <option key={w.id} value={w.id}>
                  {language === 'ar' ? w.name_ar : w.name_en || w.name_ar}
                </option>
              ))}
            </select>
            <select
              className="form-input"
              value={filterExpiry}
              onChange={(e) => {
                setFilterExpiry(e.target.value);
                setPage(1);
              }}
            >
              <option value="">{t.common.all}</option>
              <option value="VALID">VALID</option>
              <option value="NEAR_EXPIRY">NEAR_EXPIRY</option>
              <option value="EXPIRED">EXPIRED</option>
            </select>
            <label className="form-checkbox">
              <input
                type="checkbox"
                checked={filterLowStockOnly}
                onChange={(e) => {
                  setFilterLowStockOnly(e.target.checked);
                  setPage(1);
                }}
              />
              <span>{t.phase3.pharmacy.lowStockOnlyFilter}</span>
            </label>
          </div>

          {movementBatch && (
            <form onSubmit={handleRecordMovement} className="subform-box" style={{ marginBottom: '1rem' }}>
              <h4 style={{ marginTop: 0 }}>
                {t.phase3.pharmacy.recordMovement} — {movementBatch.batch_number}
              </h4>
              <div className="form-grid">
                <label className="form-label">
                  {t.phase3.pharmacy.movementType}
                  <select
                    className="form-input"
                    value={movementType}
                    onChange={(e) =>
                      setMovementType(
                        e.target.value as Extract<
                          StockMovementType,
                          'RETURN' | 'ADJUSTMENT' | 'LOSS_DAMAGE' | 'EXPIRY_DISPOSAL'
                        >
                      )
                    }
                  >
                    <option value="RETURN">{t.phase3.enums.movementTypes.RETURN}</option>
                    <option value="LOSS_DAMAGE">{t.phase3.enums.movementTypes.LOSS_DAMAGE}</option>
                    <option value="EXPIRY_DISPOSAL">{t.phase3.enums.movementTypes.EXPIRY_DISPOSAL}</option>
                    {isAdmin && <option value="ADJUSTMENT">{t.phase3.enums.movementTypes.ADJUSTMENT}</option>}
                  </select>
                </label>
                <label className="form-label">
                  {t.phase3.pharmacy.movementQty}
                  <input
                    type="number"
                    step="0.001"
                    className="form-input"
                    value={movementQty}
                    onChange={(e) => setMovementQty(Number(e.target.value))}
                    required
                  />
                </label>
                <label className="form-label">
                  {t.phase3.pharmacy.reason} *
                  <input
                    type="text"
                    className="form-input"
                    value={movementReason}
                    onChange={(e) => setMovementReason(e.target.value)}
                    required
                  />
                </label>
              </div>
              <div className="action-row" style={{ marginTop: '0.75rem' }}>
                <button type="submit" className="btn btn-primary btn-sm" disabled={saving}>
                  {saving ? t.common.saving : t.common.save}
                </button>
                <button
                  type="button"
                  className="btn btn-secondary btn-sm"
                  onClick={() => setMovementBatch(null)}
                >
                  {t.common.cancel}
                </button>
              </div>
            </form>
          )}

          {loading ? (
            <LoadingState />
          ) : batches.length === 0 ? (
            <p className="muted-text">{t.common.noData}</p>
          ) : (
            <div className="table-responsive">
              <table className="data-table">
                <thead>
                  <tr>
                    <th>{t.phase3.pharmacy.batchNumber}</th>
                    <th>{t.phase3.pharmacy.selectMedicine}</th>
                    <th>{t.phase3.pharmacy.selectWarehouse}</th>
                    <th>{t.phase3.pharmacy.quantityRemaining}</th>
                    <th>{t.phase3.pharmacy.expiryDate}</th>
                    <th>{t.common.actions}</th>
                  </tr>
                </thead>
                <tbody>
                  {batches.map((b) => (
                    <tr key={b.id}>
                      <td><code>{b.batch_number}</code></td>
                      <td>
                        {b.medicine
                          ? `${language === 'ar' ? b.medicine.generic_name_ar : b.medicine.generic_name_en} (${b.medicine.strength})`
                          : '-'}
                      </td>
                      <td>{b.warehouse ? (language === 'ar' ? b.warehouse.name_ar : b.warehouse.name_en || b.warehouse.name_ar) : '-'}</td>
                      <td>
                        {b.quantity_remaining} / {b.quantity_received} {b.unit_of_measure}
                      </td>
                      <td>{b.expiry_date ?? '-'}</td>
                      <td>
                        <button
                          type="button"
                          className="btn btn-secondary btn-sm"
                          onClick={() => {
                            setMovementBatch(b);
                            setMovementQty(1);
                            setMovementReason('');
                          }}
                        >
                          {t.phase3.pharmacy.recordMovement}
                        </button>
                      </td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
          )}

          {meta && <Pagination meta={meta} onPageChange={setPage} />}
        </section>
      )}

      {tab === 'receive' && (
        <section className="card">
          <form onSubmit={handleReceive} noValidate>
            <div className="form-grid">
              <label className="form-label">
                {t.phase3.pharmacy.selectWarehouse} *
                <select
                  className="form-input"
                  value={rcvWarehouseId}
                  onChange={(e) => setRcvWarehouseId(e.target.value ? Number(e.target.value) : '')}
                  required
                >
                  <option value="">--</option>
                  {warehouses.map((w) => (
                    <option key={w.id} value={w.id}>
                      {language === 'ar' ? w.name_ar : w.name_en || w.name_ar}
                    </option>
                  ))}
                </select>
              </label>
              <label className="form-label">
                {t.phase3.pharmacy.selectMedicine} *
                <select
                  className="form-input"
                  value={rcvMedicineId}
                  onChange={(e) => setRcvMedicineId(e.target.value ? Number(e.target.value) : '')}
                  required
                >
                  <option value="">--</option>
                  {medicines.map((m) => (
                    <option key={m.id} value={m.id}>
                      {language === 'ar' ? m.generic_name_ar : m.generic_name_en} — {m.strength}
                    </option>
                  ))}
                </select>
              </label>
              <label className="form-label">
                {t.phase3.pharmacy.batchNumber} *
                <input
                  type="text"
                  className="form-input"
                  value={rcvBatchNo}
                  onChange={(e) => setRcvBatchNo(e.target.value)}
                  required
                />
              </label>
              <label className="form-label">
                {t.phase3.pharmacy.unitOfMeasure}
                <input
                  type="text"
                  className="form-input"
                  value={rcvUnit}
                  onChange={(e) => setRcvUnit(e.target.value)}
                />
              </label>
              <label className="form-label">
                {t.phase3.pharmacy.quantityReceived} *
                <input
                  type="number"
                  step="0.001"
                  min={0.001}
                  className="form-input"
                  value={rcvQty}
                  onChange={(e) => setRcvQty(Number(e.target.value))}
                  required
                />
              </label>
              <label className="form-label">
                {t.phase3.pharmacy.lowStockThreshold}
                <input
                  type="number"
                  step="0.001"
                  min={0}
                  className="form-input"
                  value={rcvThreshold}
                  onChange={(e) => setRcvThreshold(Number(e.target.value))}
                />
              </label>
              <label className="form-label">
                {t.phase3.pharmacy.manufacturingDate}
                <input
                  type="date"
                  className="form-input"
                  value={rcvMfgDate}
                  onChange={(e) => setRcvMfgDate(e.target.value)}
                />
              </label>
              <label className="form-label">
                {t.phase3.pharmacy.expiryDate}
                <input
                  type="date"
                  className="form-input"
                  value={rcvExpDate}
                  onChange={(e) => setRcvExpDate(e.target.value)}
                />
              </label>
              <label className="form-label">
                {t.phase3.pharmacy.supplierName}
                <input
                  type="text"
                  className="form-input"
                  value={rcvSupplier}
                  onChange={(e) => setRcvSupplier(e.target.value)}
                />
              </label>
              <label className="form-label">
                {t.phase3.pharmacy.storageLocation}
                <input
                  type="text"
                  className="form-input"
                  value={rcvLocation}
                  onChange={(e) => setRcvLocation(e.target.value)}
                />
              </label>
            </div>
            <div className="action-row" style={{ marginTop: '1rem' }}>
              <button type="submit" className="btn btn-primary" disabled={saving}>
                {saving ? t.common.saving : t.common.save}
              </button>
            </div>
          </form>
        </section>
      )}

      {tab === 'issue' && (
        <section className="card">
          <form onSubmit={handleIssueFefo} noValidate>
            <div className="form-grid">
              <label className="form-label">
                {t.phase3.pharmacy.selectWarehouse} *
                <select
                  className="form-input"
                  value={issWarehouseId}
                  onChange={(e) => setIssWarehouseId(e.target.value ? Number(e.target.value) : '')}
                  required
                >
                  <option value="">--</option>
                  {warehouses.map((w) => (
                    <option key={w.id} value={w.id}>
                      {language === 'ar' ? w.name_ar : w.name_en || w.name_ar}
                    </option>
                  ))}
                </select>
              </label>
              <label className="form-label">
                {t.phase3.pharmacy.selectMedicine} *
                <select
                  className="form-input"
                  value={issMedicineId}
                  onChange={(e) => setIssMedicineId(e.target.value ? Number(e.target.value) : '')}
                  required
                >
                  <option value="">--</option>
                  {medicines.map((m) => (
                    <option key={m.id} value={m.id}>
                      {language === 'ar' ? m.generic_name_ar : m.generic_name_en} — {m.strength}
                    </option>
                  ))}
                </select>
              </label>
              <label className="form-label">
                {t.phase3.pharmacy.issueQuantity} *
                <input
                  type="number"
                  step="0.001"
                  min={0.001}
                  className="form-input"
                  value={issQty}
                  onChange={(e) => setIssQty(Number(e.target.value))}
                  required
                />
              </label>
              <label className="form-label">
                {t.phase3.pharmacy.destinationFacility}
                <select
                  className="form-input"
                  value={issDestFacilityId}
                  onChange={(e) => setIssDestFacilityId(e.target.value ? Number(e.target.value) : '')}
                >
                  <option value="">--</option>
                  {facilities.map((f) => (
                    <option key={f.id} value={f.id}>
                      {language === 'ar' ? f.name_ar : f.name_en}
                    </option>
                  ))}
                </select>
              </label>
              <label className="form-label">
                {t.phase3.pharmacy.destinationDepartment}
                <select
                  className="form-input"
                  value={issDestDeptId}
                  onChange={(e) => setIssDestDeptId(e.target.value ? Number(e.target.value) : '')}
                >
                  <option value="">--</option>
                  {facilityDepts.map((d) => (
                    <option key={d.id} value={d.id}>
                      {d.department_catalog
                        ? language === 'ar'
                          ? d.department_catalog.name_ar
                          : d.department_catalog.name_en
                        : d.id}
                    </option>
                  ))}
                </select>
              </label>
              <label className="form-label">
                {t.phase3.pharmacy.reason}
                <input
                  type="text"
                  className="form-input"
                  value={issReason}
                  onChange={(e) => setIssReason(e.target.value)}
                />
              </label>
            </div>
            {isCrossFacilityIssue && (
              <div className="alert alert-warning" style={{ marginTop: '0.75rem' }}>
                {t.phase3.pharmacy.crossFacilityNotice}
              </div>
            )}
            {isAdmin && (
              <div style={{ display: 'flex', flexWrap: 'wrap', gap: '1rem', marginTop: '0.75rem' }}>
                <label className="form-checkbox">
                  <input
                    type="checkbox"
                    checked={issAllowExpired}
                    onChange={(e) => setIssAllowExpired(e.target.checked)}
                  />
                  <span>{t.phase3.pharmacy.allowExpiredException}</span>
                </label>
                {isCrossFacilityIssue && (
                  <label className="form-checkbox">
                    <input
                      type="checkbox"
                      checked={issAllowCrossFacilityEmergency}
                      onChange={(e) => setIssAllowCrossFacilityEmergency(e.target.checked)}
                    />
                    <span>{t.phase3.pharmacy.allowCrossFacilityEmergency}</span>
                  </label>
                )}
              </div>
            )}
            <div className="action-row" style={{ marginTop: '1rem' }}>
              <button type="submit" className="btn btn-primary" disabled={saving}>
                {saving ? t.common.saving : t.phase3.pharmacy.issueSubmit}
              </button>
            </div>
          </form>

          {fefoResult && (
            <div style={{ marginTop: '1.25rem' }}>
              <h4>{t.phase3.pharmacy.fefoAllocationsTitle}</h4>
              <table className="data-table">
                <thead>
                  <tr>
                    <th>{t.phase3.pharmacy.batchNumber}</th>
                    <th>{t.phase3.pharmacy.expiryDate}</th>
                    <th>{t.phase3.pharmacy.issueQuantity}</th>
                    <th>{t.phase3.warehouse.ledgerBalanceAfter}</th>
                  </tr>
                </thead>
                <tbody>
                  {fefoResult.map((a) => (
                    <tr key={a.batch_id}>
                      <td><code>{a.batch_number}</code></td>
                      <td>{a.expiry_date ?? '-'}</td>
                      <td>{a.quantity_issued}</td>
                      <td>{a.balance_after}</td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
          )}
        </section>
      )}

      {tab === 'alerts' && (
        <section className="card">
          {loadingAlerts ? (
            <LoadingState label={t.phase3.pharmacy.loadingAlerts} />
          ) : !alerts ? (
            <p className="muted-text">{t.common.noData}</p>
          ) : (
            <div className="page-stack">
              <div className="card-grid">
                <div className="stat-card">
                  <div className="stat-label">{t.phase3.pharmacy.expiredAlert}</div>
                  <div className="stat-value">{alerts.counts.expired}</div>
                </div>
                <div className="stat-card">
                  <div className="stat-label">{t.phase3.pharmacy.nearExpiryAlert}</div>
                  <div className="stat-value">{alerts.counts.near_expiry}</div>
                </div>
                <div className="stat-card">
                  <div className="stat-label">{t.phase3.pharmacy.lowStockAlert}</div>
                  <div className="stat-value">{alerts.counts.low_stock}</div>
                </div>
                <div className="stat-card">
                  <div className="stat-label">{t.phase3.pharmacy.zeroStockAlert}</div>
                  <div className="stat-value">{alerts.counts.zero_stock}</div>
                </div>
              </div>

              {(
                [
                  { key: 'expired', title: t.phase3.pharmacy.expiredAlert, rows: alerts.expired },
                  { key: 'near_expiry', title: t.phase3.pharmacy.nearExpiryAlert, rows: alerts.near_expiry },
                  { key: 'low_stock', title: t.phase3.pharmacy.lowStockAlert, rows: alerts.low_stock },
                  { key: 'zero_stock', title: t.phase3.pharmacy.zeroStockAlert, rows: alerts.zero_stock },
                ] as const
              ).map((group) => (
                <div key={group.key} className="subform-box">
                  <h4 style={{ marginTop: 0 }}>
                    {group.title} ({alerts.counts[group.key]})
                  </h4>
                  {group.rows.length === 0 ? (
                    <p className="muted-text">{t.phase3.pharmacy.noAlertItems}</p>
                  ) : (
                    <div className="table-responsive">
                      <table className="data-table">
                        <thead>
                          <tr>
                            <th>{t.phase3.pharmacy.batchNumber}</th>
                            <th>{t.phase3.pharmacy.selectMedicine}</th>
                            <th>{t.phase3.pharmacy.selectWarehouse}</th>
                            <th>{t.phase3.pharmacy.quantityRemaining}</th>
                            <th>{t.phase3.pharmacy.threshold}</th>
                            <th>{t.phase3.pharmacy.expiryDate}</th>
                          </tr>
                        </thead>
                        <tbody>
                          {group.rows.map((item) => (
                            <tr key={`${group.key}-${item.id}`}>
                              <td><code>{item.batch_number}</code></td>
                              <td>
                                {item.medicine
                                  ? `${language === 'ar' ? item.medicine.generic_name_ar : item.medicine.generic_name_en}`
                                  : '-'}
                              </td>
                              <td>
                                {item.warehouse
                                  ? language === 'ar'
                                    ? item.warehouse.name_ar
                                    : item.warehouse.name_en || item.warehouse.name_ar
                                  : '-'}
                              </td>
                              <td>{item.quantity_remaining} {item.unit_of_measure}</td>
                              <td>{item.low_stock_threshold}</td>
                              <td>{item.expiry_date ?? '-'}</td>
                            </tr>
                          ))}
                        </tbody>
                      </table>
                    </div>
                  )}
                </div>
              ))}
            </div>
          )}
        </section>
      )}

      {tab === 'catalog' && (
        <section className="card">
          <h3>{t.phase3.pharmacy.addMedicineTitle}</h3>
          <form onSubmit={handleAddMedicine} className="subform-box" style={{ marginBottom: '1rem' }}>
            <div className="form-grid">
              <label className="form-label">
                {t.facilities.code} *
                <input className="form-input" value={medCode} onChange={(e) => setMedCode(e.target.value)} required />
              </label>
              <label className="form-label">
                {t.facilities.nameAr} *
                <input className="form-input" value={medNameAr} onChange={(e) => setMedNameAr(e.target.value)} required />
              </label>
              <label className="form-label">
                {t.facilities.nameEn} *
                <input className="form-input" value={medNameEn} onChange={(e) => setMedNameEn(e.target.value)} required />
              </label>
              <label className="form-label">
                {t.phase3.pharmacy.dosageForm} *
                <input className="form-input" value={medForm} onChange={(e) => setMedForm(e.target.value)} required />
              </label>
              <label className="form-label">
                {t.phase3.pharmacy.strength} *
                <input className="form-input" value={medStrength} onChange={(e) => setMedStrength(e.target.value)} required />
              </label>
            </div>
            <div className="action-row" style={{ marginTop: '0.75rem' }}>
              <button type="submit" className="btn btn-primary btn-sm" disabled={saving}>
                {saving ? t.common.saving : t.common.create}
              </button>
            </div>
          </form>

          <table className="data-table">
            <thead>
              <tr>
                <th>{t.facilities.code}</th>
                <th>{t.facilities.nameAr}</th>
                <th>{t.facilities.nameEn}</th>
                <th>{t.phase3.pharmacy.dosageForm}</th>
                <th>{t.phase3.pharmacy.strength}</th>
              </tr>
            </thead>
            <tbody>
              {medicines.map((m) => (
                <tr key={m.id}>
                  <td><code>{m.code}</code></td>
                  <td>{m.generic_name_ar}</td>
                  <td>{m.generic_name_en}</td>
                  <td>{m.dosage_form}</td>
                  <td>{m.strength}</td>
                </tr>
              ))}
            </tbody>
          </table>
        </section>
      )}
    </div>
  );
};

export default PharmacyPage;
