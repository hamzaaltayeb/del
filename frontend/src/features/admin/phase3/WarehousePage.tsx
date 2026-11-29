import React, { useCallback, useEffect, useState } from 'react';
import { LoadingState } from '../../../components/LoadingState';
import { Pagination } from '../../../components/Pagination';
import { useAuth } from '../../../contexts/AuthContext';
import { useI18n } from '../../../contexts/I18nContext';
import { fetchFacilities } from '../../../services/facilityService';
import {
  cancelWarehouseTransfer,
  confirmWarehouseTransferReceipt,
  createWarehouse,
  deleteWarehouse,
  dispatchWarehouseTransfer,
  getWarehouseDetail,
  listInventoryBatches,
  listStockLedger,
  listWarehouses,
  listWarehouseTransfers,
  updateWarehouse,
} from '../../../services/phase3Service';
import { fetchLocalities } from '../../../services/referenceService';
import {
  HealthFacility,
  InventoryBatch,
  LocalityReference,
  PaginationMeta,
  StockLedgerEntry,
  Warehouse,
  WarehouseDetailResponse,
  WarehouseTransfer,
  WarehouseType,
} from '../../../types/api';

type WarehouseTab = 'warehouses' | 'transfers' | 'ledger';

export const WarehousePage: React.FC = () => {
  const { t, language } = useI18n();
  const { user } = useAuth();
  const isAdmin = user?.role === 'SYSTEM_ADMIN';

  const [tab, setTab] = useState<WarehouseTab>('warehouses');
  const [warehouses, setWarehouses] = useState<Warehouse[]>([]);
  const [facilities, setFacilities] = useState<HealthFacility[]>([]);
  const [localities, setLocalities] = useState<LocalityReference[]>([]);
  const [batches, setBatches] = useState<InventoryBatch[]>([]);
  const [transfers, setTransfers] = useState<WarehouseTransfer[]>([]);
  const [ledger, setLedger] = useState<StockLedgerEntry[]>([]);
  const [ledgerMeta, setLedgerMeta] = useState<PaginationMeta | null>(null);
  const [ledgerPage, setLedgerPage] = useState(1);

  const [loading, setLoading] = useState(true);
  const [saving, setSaving] = useState(false);
  const [error, setError] = useState('');
  const [successMsg, setSuccessMsg] = useState('');

  // Create warehouse form
  const [whCode, setWhCode] = useState('');
  const [whNameAr, setWhNameAr] = useState('');
  const [whNameEn, setWhNameEn] = useState('');
  const [whType, setWhType] = useState<WarehouseType>('FACILITY_STORE');
  const [whFacilityId, setWhFacilityId] = useState<number | ''>('');
  const [whLocalityId, setWhLocalityId] = useState<number | ''>('');

  // Edit warehouse state
  const [editingWarehouse, setEditingWarehouse] = useState<Warehouse | null>(null);
  const [editWhNameAr, setEditWhNameAr] = useState('');
  const [editWhNameEn, setEditWhNameEn] = useState('');
  const [editWhType, setEditWhType] = useState<WarehouseType>('FACILITY_STORE');
  const [editWhLocalityId, setEditWhLocalityId] = useState<number | ''>('');
  const [editWhActive, setEditWhActive] = useState(true);
  const [editWhNotes, setEditWhNotes] = useState('');

  // Warehouse reconciliation detail viewer
  const [warehouseDetail, setWarehouseDetail] = useState<WarehouseDetailResponse | null>(null);

  // Dispatch transfer form (multi-item)
  const [srcWhId, setSrcWhId] = useState<number | ''>('');
  const [dstWhId, setDstWhId] = useState<number | ''>('');
  const [transferItems, setTransferItems] = useState<Array<{ source_batch_id: number | ''; quantity: number }>>([
    { source_batch_id: '', quantity: 1 },
  ]);
  const [trfNotes, setTrfNotes] = useState('');

  // Receipt confirmation state
  const [confirmingTransfer, setConfirmingTransfer] = useState<WarehouseTransfer | null>(null);
  const [receiptQuantities, setReceiptQuantities] = useState<Record<number, number>>({});
  const [receiptReasons, setReceiptReasons] = useState<Record<number, string>>({});
  const [discrepancyNotes, setDiscrepancyNotes] = useState('');

  // Transfer cancellation state
  const [cancellingTransfer, setCancellingTransfer] = useState<WarehouseTransfer | null>(null);
  const [cancelReason, setCancelReason] = useState('');

  const loadAll = useCallback(async () => {
    setLoading(true);
    setError('');
    try {
      const [whRes, facRes, locRes, batchRes, trfRes] = await Promise.all([
        listWarehouses({ per_page: 100 }),
        fetchFacilities({ per_page: 100 }),
        fetchLocalities(),
        listInventoryBatches({ per_page: 100 }),
        listWarehouseTransfers({ per_page: 50 }),
      ]);
      setWarehouses(whRes.data);
      setFacilities(facRes.data);
      setLocalities(locRes);
      setBatches(batchRes.data);
      setTransfers(trfRes.data);
    } catch (err) {
      setError(err instanceof Error ? err.message : t.common.unexpectedError);
    } finally {
      setLoading(false);
    }
  }, [t.common.unexpectedError]);

  const loadLedger = useCallback(async () => {
    try {
      const res = await listStockLedger({ page: ledgerPage, per_page: 20 });
      setLedger(res.data);
      setLedgerMeta(res.meta ?? null);
    } catch (err) {
      setError(err instanceof Error ? err.message : t.common.unexpectedError);
    }
  }, [ledgerPage, t.common.unexpectedError]);

  useEffect(() => {
    void loadAll();
  }, [loadAll]);

  useEffect(() => {
    if (tab === 'ledger') {
      void loadLedger();
    }
  }, [tab, loadLedger]);

  const handleCreateWarehouse = async (e: React.FormEvent) => {
    e.preventDefault();
    setError('');
    setSuccessMsg('');
    if (!whCode.trim() || !whNameAr.trim()) {
      setError(t.phase3.warehouse.validationWarehouse);
      return;
    }
    setSaving(true);
    try {
      await createWarehouse({
        code: whCode.trim(),
        name_ar: whNameAr.trim(),
        name_en: whNameEn.trim() || null,
        warehouse_type: whType,
        facility_id: whFacilityId === '' ? null : Number(whFacilityId),
        locality_id: whLocalityId === '' ? null : Number(whLocalityId),
      });
      setWhCode('');
      setWhNameAr('');
      setWhNameEn('');
      setSuccessMsg(t.common.savedSuccess);
      await loadAll();
    } catch (err) {
      setError(err instanceof Error ? err.message : t.common.unexpectedError);
    } finally {
      setSaving(false);
    }
  };

  const handleDeleteWarehouse = async (id: number) => {
    if (!window.confirm(t.common.confirmDelete)) return;
    setError('');
    setSuccessMsg('');
    try {
      await deleteWarehouse(id);
      setSuccessMsg(t.common.savedSuccess);
      await loadAll();
    } catch (err) {
      setError(err instanceof Error ? err.message : t.common.unexpectedError);
    }
  };

  const startEditWarehouse = (w: Warehouse) => {
    setEditingWarehouse(w);
    setEditWhNameAr(w.name_ar);
    setEditWhNameEn(w.name_en ?? '');
    setEditWhType(w.warehouse_type);
    setEditWhLocalityId(w.locality_id ?? '');
    setEditWhActive(w.is_active);
    setEditWhNotes(w.notes ?? '');
  };

  const handleUpdateWarehouse = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!editingWarehouse) return;
    setError('');
    setSuccessMsg('');
    if (!editWhNameAr.trim()) {
      setError(t.phase3.warehouse.validationWarehouse);
      return;
    }
    setSaving(true);
    try {
      await updateWarehouse(editingWarehouse.id, {
        name_ar: editWhNameAr.trim(),
        name_en: editWhNameEn.trim() || null,
        warehouse_type: editWhType,
        locality_id: editWhLocalityId === '' ? null : Number(editWhLocalityId),
        is_active: editWhActive,
        notes: editWhNotes.trim() || null,
      });
      setEditingWarehouse(null);
      setSuccessMsg(t.common.savedSuccess);
      await loadAll();
    } catch (err) {
      setError(err instanceof Error ? err.message : t.common.unexpectedError);
    } finally {
      setSaving(false);
    }
  };

  const handleToggleWarehouseActive = async (w: Warehouse) => {
    setError('');
    setSuccessMsg('');
    try {
      await updateWarehouse(w.id, { is_active: !w.is_active });
      setSuccessMsg(t.common.savedSuccess);
      await loadAll();
    } catch (err) {
      setError(err instanceof Error ? err.message : t.common.unexpectedError);
    }
  };

  const handleInspectReconciliation = async (id: number) => {
    setError('');
    try {
      const detail = await getWarehouseDetail(id);
      setWarehouseDetail(detail);
    } catch (err) {
      setError(err instanceof Error ? err.message : t.common.unexpectedError);
    }
  };

  const handleDispatchTransfer = async (e: React.FormEvent) => {
    e.preventDefault();
    setError('');
    setSuccessMsg('');
    const validItems = transferItems.filter((it) => it.source_batch_id !== '' && it.quantity > 0);
    const batchIds = validItems.map((it) => Number(it.source_batch_id));
    const hasDuplicateBatches = new Set(batchIds).size !== batchIds.length;
    if (
      srcWhId === '' ||
      dstWhId === '' ||
      srcWhId === dstWhId ||
      validItems.length !== transferItems.length ||
      validItems.length === 0 ||
      hasDuplicateBatches
    ) {
      setError(t.phase3.warehouse.validationTransferSame);
      return;
    }
    setSaving(true);
    try {
      await dispatchWarehouseTransfer({
        source_warehouse_id: Number(srcWhId),
        destination_warehouse_id: Number(dstWhId),
        notes: trfNotes.trim() || null,
        items: validItems.map((it) => ({
          source_batch_id: Number(it.source_batch_id),
          quantity: it.quantity,
        })),
      });
      setTrfNotes('');
      setTransferItems([{ source_batch_id: '', quantity: 1 }]);
      setSuccessMsg(t.common.savedSuccess);
      await loadAll();
    } catch (err) {
      setError(err instanceof Error ? err.message : t.common.unexpectedError);
    } finally {
      setSaving(false);
    }
  };

  const startConfirmReceipt = (trf: WarehouseTransfer) => {
    setConfirmingTransfer(trf);
    setCancellingTransfer(null);
    const initialQty: Record<number, number> = {};
    trf.items.forEach((it) => {
      initialQty[it.id] = Number(it.quantity_dispatched);
    });
    setReceiptQuantities(initialQty);
    setReceiptReasons({});
    setDiscrepancyNotes('');
  };

  const handleConfirmReceipt = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!confirmingTransfer) return;
    setError('');
    setSuccessMsg('');

    for (const it of confirmingTransfer.items) {
      const dispatched = Number(it.quantity_dispatched);
      const received = receiptQuantities[it.id] ?? 0;
      if (received < dispatched - 0.0001 && !(receiptReasons[it.id] ?? '').trim()) {
        setError(t.phase3.warehouse.validationDiscrepancyReason);
        return;
      }
    }

    setSaving(true);
    try {
      await confirmWarehouseTransferReceipt(confirmingTransfer.id, {
        discrepancy_notes: discrepancyNotes.trim() || null,
        items: confirmingTransfer.items.map((it) => ({
          transfer_item_id: it.id,
          quantity_received: receiptQuantities[it.id] ?? 0,
          discrepancy_reason: receiptReasons[it.id]?.trim() || null,
        })),
      });
      setConfirmingTransfer(null);
      setSuccessMsg(t.common.savedSuccess);
      await loadAll();
    } catch (err) {
      setError(err instanceof Error ? err.message : t.common.unexpectedError);
    } finally {
      setSaving(false);
    }
  };

  const handleCancelTransfer = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!cancellingTransfer || !cancelReason.trim()) return;
    setError('');
    setSuccessMsg('');
    setSaving(true);
    try {
      await cancelWarehouseTransfer(cancellingTransfer.id, cancelReason.trim());
      setCancellingTransfer(null);
      setCancelReason('');
      setSuccessMsg(t.common.savedSuccess);
      await loadAll();
    } catch (err) {
      setError(err instanceof Error ? err.message : t.common.unexpectedError);
    } finally {
      setSaving(false);
    }
  };

  const sourceBatches = batches.filter(
    (b) => srcWhId !== '' && b.warehouse_id === Number(srcWhId) && Number(b.quantity_remaining) > 0
  );

  return (
    <div className="page-stack">
      <div className="section-header-row">
        <div>
          <h1 className="page-title">{t.phase3.warehouse.title}</h1>
          <p className="page-subtitle">{t.phase3.warehouse.subtitle}</p>
        </div>
      </div>

      <div className="tabs-bar">
        {(['warehouses', 'transfers', 'ledger'] as WarehouseTab[]).map((key) => (
          <button
            key={key}
            type="button"
            className={`tab-btn${tab === key ? ' active' : ''}`}
            onClick={() => setTab(key)}
          >
            {
              {
                warehouses: t.phase3.warehouse.warehousesTab,
                transfers: t.phase3.warehouse.transfersTab,
                ledger: t.phase3.warehouse.ledgerTab,
              }[key]
            }
          </button>
        ))}
      </div>

      {error && <div className="alert alert-danger">{error}</div>}
      {successMsg && <div className="alert alert-success">{successMsg}</div>}

      {tab === 'warehouses' && (
        <section className="card">
          <h3>{t.phase3.warehouse.newWarehouse}</h3>
          <form onSubmit={handleCreateWarehouse} className="subform-box" style={{ marginBottom: '1rem' }} noValidate>
            <div className="form-grid">
              <label className="form-label">
                {t.phase3.warehouse.warehouseCode} *
                <input className="form-input" value={whCode} onChange={(e) => setWhCode(e.target.value)} required />
              </label>
              <label className="form-label">
                {t.facilities.nameAr} *
                <input className="form-input" value={whNameAr} onChange={(e) => setWhNameAr(e.target.value)} required />
              </label>
              <label className="form-label">
                {t.facilities.nameEn}
                <input className="form-input" value={whNameEn} onChange={(e) => setWhNameEn(e.target.value)} />
              </label>
              <label className="form-label">
                {t.phase3.warehouse.warehouseType} *
                <select
                  className="form-input"
                  value={whType}
                  onChange={(e) => setWhType(e.target.value as WarehouseType)}
                >
                  {Object.entries(t.phase3.enums.warehouseTypes).map(([val, lbl]) => (
                    <option key={val} value={val}>
                      {lbl}
                    </option>
                  ))}
                </select>
              </label>
              <label className="form-label">
                {t.phase3.warehouse.linkedFacility}
                <select
                  className="form-input"
                  value={whFacilityId}
                  onChange={(e) => setWhFacilityId(e.target.value ? Number(e.target.value) : '')}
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
                {t.phase3.warehouse.linkedLocality}
                <select
                  className="form-input"
                  value={whLocalityId}
                  onChange={(e) => setWhLocalityId(e.target.value ? Number(e.target.value) : '')}
                >
                  <option value="">--</option>
                  {localities.map((l) => (
                    <option key={l.id} value={l.id}>
                      {language === 'ar' ? l.name_ar : l.name_en}
                    </option>
                  ))}
                </select>
              </label>
            </div>
            <div className="action-row" style={{ marginTop: '0.75rem' }}>
              <button type="submit" className="btn btn-primary btn-sm" disabled={saving}>
                {saving ? t.common.saving : t.common.create}
              </button>
            </div>
          </form>

          {editingWarehouse && (
            <form onSubmit={handleUpdateWarehouse} className="subform-box" style={{ marginBottom: '1rem' }}>
              <h4 style={{ marginTop: 0 }}>
                {t.phase3.warehouse.editWarehouse} — <code>{editingWarehouse.code}</code>
              </h4>
              <div className="form-grid">
                <label className="form-label">
                  {t.facilities.nameAr} *
                  <input
                    className="form-input"
                    data-testid="warehouse-edit-name-ar"
                    value={editWhNameAr}
                    onChange={(e) => setEditWhNameAr(e.target.value)}
                    required
                  />
                </label>
                <label className="form-label">
                  {t.facilities.nameEn}
                  <input
                    className="form-input"
                    value={editWhNameEn}
                    onChange={(e) => setEditWhNameEn(e.target.value)}
                  />
                </label>
                <label className="form-label">
                  {t.phase3.warehouse.warehouseType} *
                  <select
                    className="form-input"
                    value={editWhType}
                    onChange={(e) => setEditWhType(e.target.value as WarehouseType)}
                  >
                    {Object.entries(t.phase3.enums.warehouseTypes).map(([val, lbl]) => (
                      <option key={val} value={val}>
                        {lbl}
                      </option>
                    ))}
                  </select>
                </label>
                <label className="form-label">
                  {t.phase3.warehouse.linkedLocality}
                  <select
                    className="form-input"
                    value={editWhLocalityId}
                    onChange={(e) => setEditWhLocalityId(e.target.value ? Number(e.target.value) : '')}
                  >
                    <option value="">--</option>
                    {localities.map((l) => (
                      <option key={l.id} value={l.id}>
                        {language === 'ar' ? l.name_ar : l.name_en}
                      </option>
                    ))}
                  </select>
                </label>
                <label className="form-label">
                  {t.facilities.notes}
                  <input
                    className="form-input"
                    value={editWhNotes}
                    onChange={(e) => setEditWhNotes(e.target.value)}
                  />
                </label>
                <label className="form-checkbox">
                  <input
                    type="checkbox"
                    checked={editWhActive}
                    onChange={(e) => setEditWhActive(e.target.checked)}
                  />
                  <span>{t.phase3.warehouse.activeLabel}</span>
                </label>
              </div>
              <div className="action-row" style={{ marginTop: '0.75rem' }}>
                <button type="submit" className="btn btn-primary btn-sm" disabled={saving} data-testid="warehouse-edit-save">
                  {saving ? t.common.saving : t.common.save}
                </button>
                <button
                  type="button"
                  className="btn btn-secondary btn-sm"
                  onClick={() => setEditingWarehouse(null)}
                >
                  {t.common.cancel}
                </button>
              </div>
            </form>
          )}

          {warehouseDetail && (
            <div className="subform-box" style={{ marginBottom: '1rem' }}>
              <div className="section-header-row">
                <h4 style={{ margin: 0 }}>
                  {t.phase3.warehouse.reconciliationTitle} —{' '}
                  {language === 'ar'
                    ? warehouseDetail.warehouse.name_ar
                    : warehouseDetail.warehouse.name_en || warehouseDetail.warehouse.name_ar}
                </h4>
                <button
                  type="button"
                  className="btn btn-secondary btn-sm"
                  onClick={() => setWarehouseDetail(null)}
                >
                  {t.common.cancel}
                </button>
              </div>
              <div className="card-grid" style={{ marginTop: '0.75rem' }}>
                <div className="stat-card">
                  <div className="stat-label">{t.phase3.warehouse.batchRemainingTotal}</div>
                  <div className="stat-value">{warehouseDetail.stock_reconciliation.batch_remaining_total}</div>
                </div>
                <div className="stat-card">
                  <div className="stat-label">{t.phase3.warehouse.ledgerDeltaTotal}</div>
                  <div className="stat-value">{warehouseDetail.stock_reconciliation.ledger_delta_total}</div>
                </div>
              </div>
              <div
                className={`alert ${warehouseDetail.stock_reconciliation.is_consistent ? 'alert-success' : 'alert-danger'}`}
                style={{ marginTop: '0.75rem', marginBottom: 0 }}
              >
                {warehouseDetail.stock_reconciliation.is_consistent
                  ? t.phase3.warehouse.reconciliationConsistent
                  : t.phase3.warehouse.reconciliationMismatch}
              </div>
            </div>
          )}

          {loading ? (
            <LoadingState />
          ) : warehouses.length === 0 ? (
            <p className="muted-text">{t.common.noData}</p>
          ) : (
            <div className="table-responsive">
              <table className="data-table">
                <thead>
                  <tr>
                    <th>{t.phase3.warehouse.warehouseCode}</th>
                    <th>{t.facilities.nameAr}</th>
                    <th>{t.phase3.warehouse.warehouseType}</th>
                    <th>{t.phase3.warehouse.linkedFacility}</th>
                    <th>{t.phase3.warehouse.activeStatus}</th>
                    <th>{t.common.actions}</th>
                  </tr>
                </thead>
                <tbody>
                  {warehouses.map((w) => (
                    <tr key={w.id}>
                      <td><code>{w.code}</code></td>
                      <td>{language === 'ar' ? w.name_ar : w.name_en || w.name_ar}</td>
                      <td>{t.phase3.enums.warehouseTypes[w.warehouse_type] ?? w.warehouse_type}</td>
                      <td>
                        {w.facility
                          ? language === 'ar'
                            ? w.facility.name_ar
                            : w.facility.name_en || w.facility.name_ar
                          : '-'}
                      </td>
                      <td>
                        {w.is_active ? t.phase3.warehouse.activeLabel : t.phase3.warehouse.inactiveLabel}
                      </td>
                      <td className="action-row">
                        <button
                          type="button"
                          className="btn btn-secondary btn-sm"
                          onClick={() => void handleInspectReconciliation(w.id)}
                        >
                          {t.phase3.warehouse.reconciliationBtn}
                        </button>
                        <button
                          type="button"
                          className="btn btn-secondary btn-sm"
                          onClick={() => startEditWarehouse(w)}
                        >
                          {t.common.edit}
                        </button>
                        <button
                          type="button"
                          className="btn btn-secondary btn-sm"
                          onClick={() => void handleToggleWarehouseActive(w)}
                        >
                          {w.is_active ? t.phase3.warehouse.deactivate : t.phase3.warehouse.reactivate}
                        </button>
                        {isAdmin && (
                          <button
                            type="button"
                            className="btn btn-danger btn-sm"
                            onClick={() => handleDeleteWarehouse(w.id)}
                          >
                            {t.common.delete}
                          </button>
                        )}
                      </td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
          )}
        </section>
      )}

      {tab === 'transfers' && (
        <section className="card">
          <h3>{t.phase3.warehouse.dispatchTransfer}</h3>
          <form onSubmit={handleDispatchTransfer} className="subform-box" style={{ marginBottom: '1rem' }} noValidate>
            <div className="form-grid">
              <label className="form-label">
                {t.phase3.warehouse.sourceWarehouse} *
                <select
                  className="form-input"
                  value={srcWhId}
                  onChange={(e) => {
                    setSrcWhId(e.target.value ? Number(e.target.value) : '');
                    setTransferItems((prev) =>
                      prev.length > 0
                        ? prev.map((it) => ({ ...it, source_batch_id: '' }))
                        : [{ source_batch_id: '', quantity: 1 }]
                    );
                  }}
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
                {t.phase3.warehouse.destinationWarehouse} *
                <select
                  className="form-input"
                  value={dstWhId}
                  onChange={(e) => setDstWhId(e.target.value ? Number(e.target.value) : '')}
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
                {t.facilities.notes}
                <input
                  type="text"
                  className="form-input"
                  value={trfNotes}
                  onChange={(e) => setTrfNotes(e.target.value)}
                />
              </label>
            </div>

            {transferItems.map((row, idx) => (
              <div key={idx} className="form-grid" style={{ marginTop: '0.5rem', alignItems: 'end' }}>
                <label className="form-label">
                  {t.phase3.warehouse.sourceBatch} #{idx + 1} *
                  <select
                    className="form-input"
                    value={row.source_batch_id}
                    onChange={(e) => {
                      const val = e.target.value ? Number(e.target.value) : '';
                      setTransferItems((prev) =>
                        prev.map((item, i) => (i === idx ? { ...item, source_batch_id: val } : item))
                      );
                    }}
                    required
                  >
                    <option value="">--</option>
                    {sourceBatches.map((b) => (
                      <option key={b.id} value={b.id}>
                        {b.batch_number} ({b.quantity_remaining} {b.unit_of_measure})
                      </option>
                    ))}
                  </select>
                </label>
                <label className="form-label">
                  {t.phase3.warehouse.transferQuantity} *
                  <input
                    type="number"
                    step="0.001"
                    min={0.001}
                    className="form-input"
                    value={row.quantity}
                    onChange={(e) => {
                      const q = Number(e.target.value);
                      setTransferItems((prev) =>
                        prev.map((item, i) => (i === idx ? { ...item, quantity: q } : item))
                      );
                    }}
                    required
                  />
                </label>
                {transferItems.length > 1 && (
                  <div>
                    <button
                      type="button"
                      className="btn btn-secondary btn-sm"
                      onClick={() =>
                        setTransferItems((prev) => prev.filter((_, i) => i !== idx))
                      }
                    >
                      {t.phase3.warehouse.removeTransferItem}
                    </button>
                  </div>
                )}
              </div>
            ))}

            <div className="action-row" style={{ marginTop: '0.75rem' }}>
              <button
                type="button"
                className="btn btn-secondary btn-sm"
                onClick={() =>
                  setTransferItems((prev) => [...prev, { source_batch_id: '', quantity: 1 }])
                }
              >
                + {t.phase3.warehouse.addTransferItem}
              </button>
              <button type="submit" className="btn btn-primary btn-sm" disabled={saving}>
                {saving ? t.common.saving : t.phase3.warehouse.dispatchTransfer}
              </button>
            </div>
          </form>

          {confirmingTransfer && (
            <form onSubmit={handleConfirmReceipt} className="subform-box" style={{ marginBottom: '1rem' }} noValidate>
              <h4 style={{ marginTop: 0 }}>
                {t.phase3.warehouse.confirmReceipt} — {confirmingTransfer.transfer_reference}
              </h4>
              {confirmingTransfer.items.map((it) => {
                const dispatched = Number(it.quantity_dispatched);
                const received = receiptQuantities[it.id] ?? 0;
                const discrepancy = Math.max(0, Math.round((dispatched - received) * 1000) / 1000);

                return (
                  <div key={it.id} className="form-grid" style={{ marginBottom: '0.5rem' }}>
                    <label className="form-label">
                      {t.phase3.warehouse.receivedQuantity} ({it.source_batch?.batch_number} — {t.phase3.warehouse.dispatchedQty}:{' '}
                      {it.quantity_dispatched}, {t.phase3.warehouse.discrepancyQty}: {discrepancy})
                      <input
                        type="number"
                        step="0.001"
                        min={0}
                        max={dispatched}
                        className="form-input"
                        value={received}
                        onChange={(e) =>
                          setReceiptQuantities((prev) => ({ ...prev, [it.id]: Number(e.target.value) }))
                        }
                      />
                    </label>
                    <label className="form-label">
                      {t.phase3.warehouse.discrepancyReason} {discrepancy > 0 ? '*' : ''}
                      <input
                        type="text"
                        className="form-input"
                        required={discrepancy > 0}
                        value={receiptReasons[it.id] ?? ''}
                        onChange={(e) =>
                          setReceiptReasons((prev) => ({ ...prev, [it.id]: e.target.value }))
                        }
                      />
                    </label>
                  </div>
                );
              })}
              <label className="form-label">
                {t.phase3.warehouse.discrepancyNotes}
                <input
                  type="text"
                  className="form-input"
                  value={discrepancyNotes}
                  onChange={(e) => setDiscrepancyNotes(e.target.value)}
                />
              </label>
              <div className="action-row" style={{ marginTop: '0.75rem' }}>
                <button type="submit" className="btn btn-primary btn-sm" disabled={saving}>
                  {saving ? t.common.saving : t.phase3.warehouse.confirmReceipt}
                </button>
                <button
                  type="button"
                  className="btn btn-secondary btn-sm"
                  onClick={() => setConfirmingTransfer(null)}
                >
                  {t.common.cancel}
                </button>
              </div>
            </form>
          )}

          {cancellingTransfer && (
            <form onSubmit={handleCancelTransfer} className="subform-box" style={{ marginBottom: '1rem' }}>
              <h4 style={{ marginTop: 0 }}>
                {t.phase3.warehouse.cancelTransfer} — {cancellingTransfer.transfer_reference}
              </h4>
              <label className="form-label">
                {t.phase3.warehouse.cancellationReason} *
                <input
                  type="text"
                  className="form-input"
                  value={cancelReason}
                  onChange={(e) => setCancelReason(e.target.value)}
                  required
                />
              </label>
              <div className="action-row" style={{ marginTop: '0.75rem' }}>
                <button type="submit" className="btn btn-danger btn-sm" disabled={saving}>
                  {saving ? t.common.saving : t.phase3.warehouse.cancelTransferConfirm}
                </button>
                <button
                  type="button"
                  className="btn btn-secondary btn-sm"
                  onClick={() => {
                    setCancellingTransfer(null);
                    setCancelReason('');
                  }}
                >
                  {t.common.cancel}
                </button>
              </div>
            </form>
          )}

          {transfers.length === 0 ? (
            <p className="muted-text">{t.common.noData}</p>
          ) : (
            <div className="table-responsive">
              <table className="data-table">
                <thead>
                  <tr>
                    <th>{t.phase3.warehouse.ledgerReference}</th>
                    <th>{t.phase3.warehouse.sourceWarehouse}</th>
                    <th>{t.phase3.warehouse.destinationWarehouse}</th>
                    <th>{t.phase3.warehouse.transferItemsCount}</th>
                    <th>{t.needs.status}</th>
                    <th>{t.common.actions}</th>
                  </tr>
                </thead>
                <tbody>
                  {transfers.map((trf) => (
                    <tr key={trf.id}>
                      <td><code>{trf.transfer_reference}</code></td>
                      <td>
                        {trf.source_warehouse
                          ? language === 'ar'
                            ? trf.source_warehouse.name_ar
                            : trf.source_warehouse.name_en || trf.source_warehouse.name_ar
                          : '-'}
                      </td>
                      <td>
                        {trf.destination_warehouse
                          ? language === 'ar'
                            ? trf.destination_warehouse.name_ar
                            : trf.destination_warehouse.name_en || trf.destination_warehouse.name_ar
                          : '-'}
                      </td>
                      <td>{trf.items.length}</td>
                      <td>{t.phase3.enums.transferStatuses[trf.status] ?? trf.status}</td>
                      <td className="action-row">
                        {trf.status === 'DISPATCHED' && (
                          <>
                            <button
                              type="button"
                              className="btn btn-primary btn-sm"
                              onClick={() => startConfirmReceipt(trf)}
                            >
                              {t.phase3.warehouse.confirmReceipt}
                            </button>
                            <button
                              type="button"
                              className="btn btn-danger btn-sm"
                              onClick={() => {
                                setCancellingTransfer(trf);
                                setConfirmingTransfer(null);
                                setCancelReason('');
                              }}
                            >
                              {t.phase3.warehouse.cancelTransfer}
                            </button>
                          </>
                        )}
                      </td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
          )}
        </section>
      )}

      {tab === 'ledger' && (
        <section className="card">
          {ledger.length === 0 ? (
            <p className="muted-text">{t.common.noData}</p>
          ) : (
            <div className="table-responsive">
              <table className="data-table">
                <thead>
                  <tr>
                    <th>{t.phase3.warehouse.ledgerReference}</th>
                    <th>{t.phase3.pharmacy.movementType}</th>
                    <th>{t.phase3.pharmacy.batchNumber}</th>
                    <th>{t.phase3.pharmacy.movementQty}</th>
                    <th>{t.phase3.warehouse.ledgerBalanceAfter}</th>
                    <th>{t.phase3.pharmacy.reason}</th>
                  </tr>
                </thead>
                <tbody>
                  {ledger.map((row) => (
                    <tr key={row.id}>
                      <td><code>{row.reference_code}</code></td>
                      <td>{t.phase3.enums.movementTypes[row.movement_type] ?? row.movement_type}</td>
                      <td><code>{row.batch?.batch_number ?? '-'}</code></td>
                      <td>{row.quantity_delta}</td>
                      <td>{row.balance_after}</td>
                      <td>{row.reason ?? '-'}</td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
          )}
          {ledgerMeta && <Pagination meta={ledgerMeta} onPageChange={setLedgerPage} />}
        </section>
      )}
    </div>
  );
};

export default WarehousePage;
