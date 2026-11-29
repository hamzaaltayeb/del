import React, { useCallback, useEffect, useState } from 'react';
import { LoadingState } from '../../../components/LoadingState';
import { Pagination } from '../../../components/Pagination';
import { useAuth } from '../../../contexts/AuthContext';
import { useI18n } from '../../../contexts/I18nContext';
import { fetchFacilities, fetchFacilityDepartments } from '../../../services/facilityService';
import {
  getOxygenCylinder,
  listOxygenCylinders,
  listWarehouses,
  registerOxygenCylinder,
  transitionOxygenCylinder,
} from '../../../services/phase3Service';
import {
  FacilityDepartment,
  HealthFacility,
  OxygenCylinder,
  OxygenCylinderStatus,
  OxygenMovementType,
  OxygenSummaryCounts,
  PaginationMeta,
  Warehouse,
} from '../../../types/api';

export const OxygenPage: React.FC = () => {
  const { t, language } = useI18n();
  const { user } = useAuth();
  const isAdmin = user?.role === 'SYSTEM_ADMIN';

  const [cylinders, setCylinders] = useState<OxygenCylinder[]>([]);
  const [summary, setSummary] = useState<OxygenSummaryCounts>({
    full: 0,
    empty: 0,
    in_use: 0,
    maintenance: 0,
    damaged: 0,
    withdrawn: 0,
  });
  const [meta, setMeta] = useState<PaginationMeta | null>(null);
  const [page, setPage] = useState(1);
  const [filterFacilityId, setFilterFacilityId] = useState<number | ''>('');
  const [filterStatus, setFilterStatus] = useState<OxygenCylinderStatus | ''>('');
  const [searchQ, setSearchQ] = useState('');

  const [facilities, setFacilities] = useState<HealthFacility[]>([]);
  const [warehouses, setWarehouses] = useState<Warehouse[]>([]);
  const [facilityDepts, setFacilityDepts] = useState<FacilityDepartment[]>([]);

  const [loading, setLoading] = useState(true);
  const [saving, setSaving] = useState(false);
  const [error, setError] = useState('');
  const [successMsg, setSuccessMsg] = useState('');

  // Register form
  const [regFacilityId, setRegFacilityId] = useState<number | ''>('');
  const [regWarehouseId, setRegWarehouseId] = useState<number | ''>('');
  const [regDeptId, setRegDeptId] = useState<number | ''>('');
  const [regSerial, setRegSerial] = useState('');
  const [regCapacity, setRegCapacity] = useState(40);
  const [regStatus, setRegStatus] = useState<'FULL' | 'EMPTY'>('FULL');
  const [regLocation, setRegLocation] = useState('');

  // Transition modal/panel
  const [activeCylinder, setActiveCylinder] = useState<OxygenCylinder | null>(null);
  const [movType, setMovType] = useState<Exclude<OxygenMovementType, 'RECEIVE'>>('DISPATCH');
  const [movToStatus, setMovToStatus] = useState<OxygenCylinderStatus>('EMPTY');
  const [movLocation, setMovLocation] = useState('');
  const [movPressure, setMovPressure] = useState<string>('');
  const [movVolume, setMovVolume] = useState<string>('');
  const [movReason, setMovReason] = useState('');
  const [movDestFacilityId, setMovDestFacilityId] = useState<number | ''>('');
  const [movDestDeptId, setMovDestDeptId] = useState<number | ''>('');
  const [movDestWarehouseId, setMovDestWarehouseId] = useState<number | ''>('');
  const [destFacilityDepts, setDestFacilityDepts] = useState<FacilityDepartment[]>([]);

  // History viewer
  const [historyCylinder, setHistoryCylinder] = useState<OxygenCylinder | null>(null);

  const loadBootstrap = useCallback(async () => {
    try {
      const [facRes, whRes] = await Promise.all([
        fetchFacilities({ per_page: 100 }),
        listWarehouses({ per_page: 100 }),
      ]);
      setFacilities(facRes.data);
      setWarehouses(whRes.data);
    } catch {
      // handled on main load
    }
  }, []);

  const loadCylinders = useCallback(async () => {
    setLoading(true);
    setError('');
    try {
      const res = await listOxygenCylinders({
        page,
        per_page: 15,
        facility_id: filterFacilityId,
        status: filterStatus,
        q: searchQ || undefined,
      });
      setCylinders(res.data);
      setSummary(res.summary);
      setMeta(res.meta ?? null);
    } catch (err) {
      setError(err instanceof Error ? err.message : t.common.unexpectedError);
    } finally {
      setLoading(false);
    }
  }, [page, filterFacilityId, filterStatus, searchQ, t.common.unexpectedError]);

  useEffect(() => {
    void loadBootstrap();
  }, [loadBootstrap]);

  useEffect(() => {
    void loadCylinders();
  }, [loadCylinders]);

  useEffect(() => {
    if (regFacilityId === '') {
      setFacilityDepts([]);
      setRegDeptId('');
      return;
    }
    void fetchFacilityDepartments(Number(regFacilityId))
      .then((depts) => setFacilityDepts(depts))
      .catch(() => setFacilityDepts([]));
  }, [regFacilityId]);

  useEffect(() => {
    const targetFacId =
      movType === 'TRANSFER' && movDestFacilityId !== ''
        ? Number(movDestFacilityId)
        : activeCylinder?.facility_id;
    if (!targetFacId) {
      setDestFacilityDepts([]);
      return;
    }
    void fetchFacilityDepartments(targetFacId)
      .then((depts) => setDestFacilityDepts(depts))
      .catch(() => setDestFacilityDepts([]));
  }, [movType, movDestFacilityId, activeCylinder?.facility_id]);

  const handleRegister = async (e: React.FormEvent) => {
    e.preventDefault();
    setError('');
    setSuccessMsg('');
    if (regFacilityId === '' || !regSerial.trim() || regCapacity <= 0) {
      setError(t.facilities.validationRequiredFields);
      return;
    }
    setSaving(true);
    try {
      await registerOxygenCylinder({
        facility_id: Number(regFacilityId),
        warehouse_id: regWarehouseId === '' ? null : Number(regWarehouseId),
        facility_department_id: regDeptId === '' ? null : Number(regDeptId),
        serial_number: regSerial.trim(),
        capacity_liters: regCapacity,
        status: regStatus,
        current_location_note: regLocation.trim() || null,
      });
      setRegSerial('');
      setRegLocation('');
      setSuccessMsg(t.common.savedSuccess);
      await loadCylinders();
    } catch (err) {
      setError(err instanceof Error ? err.message : t.common.unexpectedError);
    } finally {
      setSaving(false);
    }
  };

  const handleTransition = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!activeCylinder) return;
    setError('');
    setSuccessMsg('');

    if (movType === 'RETURN' && movToStatus === 'DAMAGED' && !movReason.trim()) {
      setError(t.phase3.oxygen.damagedReasonRequired);
      return;
    }

    setSaving(true);
    try {
      await transitionOxygenCylinder(activeCylinder.id, {
        movement_type: movType,
        to_status: movType === 'RETURN' || movType === 'ADJUSTMENT' ? movToStatus : undefined,
        to_facility_id:
          (movType === 'TRANSFER' || movType === 'ADJUSTMENT') && movDestFacilityId !== ''
            ? Number(movDestFacilityId)
            : undefined,
        to_department_id:
          movType === 'TRANSFER' || movType === 'DISPATCH' || movType === 'ADJUSTMENT'
            ? movDestDeptId === ''
              ? null
              : Number(movDestDeptId)
            : undefined,
        warehouse_id:
          movType === 'TRANSFER' || movType === 'RETURN' || movType === 'ADJUSTMENT'
            ? movDestWarehouseId === ''
              ? null
              : Number(movDestWarehouseId)
            : undefined,
        current_location_note: movLocation.trim() || null,
        pressure_bar: movPressure ? Number(movPressure) : null,
        volume_liters: movVolume ? Number(movVolume) : null,
        reason: movReason.trim() || null,
      });
      setActiveCylinder(null);
      setMovReason('');
      setMovDestFacilityId('');
      setMovDestDeptId('');
      setMovDestWarehouseId('');
      setSuccessMsg(t.common.savedSuccess);
      await loadCylinders();
    } catch (err) {
      setError(err instanceof Error ? err.message : t.common.unexpectedError);
    } finally {
      setSaving(false);
    }
  };

  const openHistory = async (id: number) => {
    try {
      const detail = await getOxygenCylinder(id);
      setHistoryCylinder(detail);
    } catch (err) {
      setError(err instanceof Error ? err.message : t.common.unexpectedError);
    }
  };

  return (
    <div className="page-stack">
      <div className="section-header-row">
        <div>
          <h1 className="page-title">{t.phase3.oxygen.title}</h1>
          <p className="page-subtitle">{t.phase3.oxygen.subtitle}</p>
        </div>
      </div>

      <section className="card-grid">
        <div className="stat-card">
          <div className="stat-label">{t.phase3.oxygen.summaryFull}</div>
          <div className="stat-value">{summary.full}</div>
        </div>
        <div className="stat-card">
          <div className="stat-label">{t.phase3.oxygen.summaryEmpty}</div>
          <div className="stat-value">{summary.empty}</div>
        </div>
        <div className="stat-card">
          <div className="stat-label">{t.phase3.oxygen.summaryInUse}</div>
          <div className="stat-value">{summary.in_use}</div>
        </div>
        <div className="stat-card">
          <div className="stat-label">{t.phase3.oxygen.summaryMaintenance}</div>
          <div className="stat-value">{summary.maintenance}</div>
        </div>
        <div className="stat-card">
          <div className="stat-label">{t.phase3.oxygen.summaryDamaged}</div>
          <div className="stat-value">{summary.damaged}</div>
        </div>
        <div className="stat-card">
          <div className="stat-label">{t.phase3.oxygen.summaryWithdrawn}</div>
          <div className="stat-value">{summary.withdrawn}</div>
        </div>
      </section>

      {error && <div className="alert alert-danger">{error}</div>}
      {successMsg && <div className="alert alert-success">{successMsg}</div>}

      <section className="card">
        <h3>{t.phase3.oxygen.registerCylinder}</h3>
        <form onSubmit={handleRegister} className="subform-box" noValidate>
          <div className="form-grid">
            <label className="form-label">
              {t.phase3.laboratory.selectFacility} *
              <select
                className="form-input"
                value={regFacilityId}
                onChange={(e) => setRegFacilityId(e.target.value ? Number(e.target.value) : '')}
                required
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
              {t.phase3.pharmacy.selectWarehouse}
              <select
                className="form-input"
                value={regWarehouseId}
                onChange={(e) => setRegWarehouseId(e.target.value ? Number(e.target.value) : '')}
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
              {t.phase3.laboratory.linkedDepartment}
              <select
                className="form-input"
                value={regDeptId}
                onChange={(e) => setRegDeptId(e.target.value ? Number(e.target.value) : '')}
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
              {t.phase3.oxygen.serialNumber} *
              <input
                className="form-input"
                value={regSerial}
                onChange={(e) => setRegSerial(e.target.value)}
                required
              />
            </label>
            <label className="form-label">
              {t.phase3.oxygen.capacityLiters} *
              <input
                type="number"
                step="0.5"
                min={1}
                className="form-input"
                value={regCapacity}
                onChange={(e) => setRegCapacity(Number(e.target.value))}
                required
              />
            </label>
            <label className="form-label">
              {t.needs.status}
              <select
                className="form-input"
                value={regStatus}
                onChange={(e) => setRegStatus(e.target.value as 'FULL' | 'EMPTY')}
              >
                <option value="FULL">{t.phase3.enums.oxygenStatuses.FULL}</option>
                <option value="EMPTY">{t.phase3.enums.oxygenStatuses.EMPTY}</option>
              </select>
            </label>
            <label className="form-label">
              {t.phase3.oxygen.locationNote}
              <input
                className="form-input"
                value={regLocation}
                onChange={(e) => setRegLocation(e.target.value)}
              />
            </label>
          </div>
          <div className="action-row" style={{ marginTop: '0.75rem' }}>
            <button type="submit" className="btn btn-primary btn-sm" disabled={saving}>
              {saving ? t.common.saving : t.phase3.oxygen.registerCylinder}
            </button>
          </div>
        </form>
      </section>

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
            value={filterFacilityId}
            onChange={(e) => {
              setFilterFacilityId(e.target.value ? Number(e.target.value) : '');
              setPage(1);
            }}
          >
            <option value="">{t.common.all}</option>
            {facilities.map((f) => (
              <option key={f.id} value={f.id}>
                {language === 'ar' ? f.name_ar : f.name_en}
              </option>
            ))}
          </select>
          <select
            className="form-input"
            value={filterStatus}
            onChange={(e) => {
              setFilterStatus((e.target.value as OxygenCylinderStatus) || '');
              setPage(1);
            }}
          >
            <option value="">{t.common.all}</option>
            {Object.entries(t.phase3.enums.oxygenStatuses).map(([val, lbl]) => (
              <option key={val} value={val}>
                {lbl}
              </option>
            ))}
          </select>
        </div>

        {activeCylinder && (
          <form onSubmit={handleTransition} className="subform-box" style={{ marginBottom: '1rem' }}>
            <h4 style={{ marginTop: 0 }}>
              {t.phase3.oxygen.transitionAction} — {activeCylinder.serial_number} (
              {t.phase3.enums.oxygenStatuses[activeCylinder.status]})
            </h4>
            <div className="form-grid">
              <label className="form-label">
                {t.phase3.pharmacy.movementType}
                <select
                  className="form-input"
                  value={movType}
                  onChange={(e) => {
                    const nextType = e.target.value as Exclude<OxygenMovementType, 'RECEIVE'>;
                    setMovType(nextType);
                    if (nextType === 'RETURN' && !['EMPTY', 'FULL', 'DAMAGED'].includes(movToStatus)) {
                      setMovToStatus('EMPTY');
                    }
                  }}
                >
                  <option value="DISPATCH">{t.phase3.enums.oxygenMovements.DISPATCH}</option>
                  <option value="RETURN">{t.phase3.enums.oxygenMovements.RETURN}</option>
                  <option value="FILL">{t.phase3.enums.oxygenMovements.FILL}</option>
                  <option value="TRANSFER">{t.phase3.enums.oxygenMovements.TRANSFER}</option>
                  <option value="MAINTENANCE_START">{t.phase3.enums.oxygenMovements.MAINTENANCE_START}</option>
                  <option value="MAINTENANCE_COMPLETE">{t.phase3.enums.oxygenMovements.MAINTENANCE_COMPLETE}</option>
                  <option value="MARK_DAMAGED">{t.phase3.enums.oxygenMovements.MARK_DAMAGED}</option>
                  <option value="WITHDRAW">{t.phase3.enums.oxygenMovements.WITHDRAW}</option>
                  {isAdmin && <option value="ADJUSTMENT">{t.phase3.enums.oxygenMovements.ADJUSTMENT}</option>}
                </select>
              </label>
              {(movType === 'TRANSFER' || (isAdmin && movType === 'ADJUSTMENT')) && (
                <>
                  <label className="form-label">
                    {t.phase3.pharmacy.destinationFacility}
                    <select
                      className="form-input"
                      value={movDestFacilityId}
                      onChange={(e) => {
                        const nextFacId = e.target.value ? Number(e.target.value) : '';
                        setMovDestFacilityId(nextFacId);
                        setMovDestDeptId('');
                        setMovDestWarehouseId('');
                        if (
                          nextFacId !== '' &&
                          nextFacId !== activeCylinder.facility_id &&
                          movLocation === (activeCylinder.current_location_note ?? '')
                        ) {
                          setMovLocation('');
                        }
                      }}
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
                    {t.phase3.oxygen.destinationDepartment}
                    <select
                      className="form-input"
                      value={movDestDeptId}
                      onChange={(e) => setMovDestDeptId(e.target.value ? Number(e.target.value) : '')}
                    >
                      <option value="">--</option>
                      {destFacilityDepts.map((d) => (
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
                    {t.phase3.oxygen.destinationWarehouse}
                    <select
                      className="form-input"
                      value={movDestWarehouseId}
                      onChange={(e) => setMovDestWarehouseId(e.target.value ? Number(e.target.value) : '')}
                    >
                      <option value="">--</option>
                      {warehouses
                        .filter((w) => {
                          const facId = movDestFacilityId !== '' ? Number(movDestFacilityId) : activeCylinder.facility_id;
                          return w.facility_id === facId;
                        })
                        .map((w) => (
                          <option key={w.id} value={w.id}>
                            {language === 'ar' ? w.name_ar : w.name_en || w.name_ar}
                          </option>
                        ))}
                    </select>
                  </label>
                </>
              )}
              {movType === 'RETURN' && (
                <>
                  <label className="form-label">
                    {t.phase3.oxygen.returnTargetStatus}
                    <select
                      className="form-input"
                      value={movToStatus}
                      onChange={(e) => setMovToStatus(e.target.value as OxygenCylinderStatus)}
                    >
                      {(['EMPTY', 'FULL', 'DAMAGED'] as const).map((st) => (
                        <option key={st} value={st}>
                          {t.phase3.enums.oxygenStatuses[st]}
                        </option>
                      ))}
                    </select>
                  </label>
                  <label className="form-label">
                    {t.phase3.oxygen.destinationWarehouse}
                    <select
                      className="form-input"
                      value={movDestWarehouseId}
                      onChange={(e) => setMovDestWarehouseId(e.target.value ? Number(e.target.value) : '')}
                    >
                      <option value="">--</option>
                      {warehouses
                        .filter((w) => w.facility_id === activeCylinder.facility_id)
                        .map((w) => (
                          <option key={w.id} value={w.id}>
                            {language === 'ar' ? w.name_ar : w.name_en || w.name_ar}
                          </option>
                        ))}
                    </select>
                  </label>
                </>
              )}
              {isAdmin && movType === 'ADJUSTMENT' && (
                <label className="form-label">
                  {t.phase3.oxygen.adjustmentTargetStatus}
                  <select
                    className="form-input"
                    value={movToStatus}
                    onChange={(e) => setMovToStatus(e.target.value as OxygenCylinderStatus)}
                  >
                    {Object.entries(t.phase3.enums.oxygenStatuses).map(([val, lbl]) => (
                      <option key={val} value={val}>
                        {lbl}
                      </option>
                    ))}
                  </select>
                </label>
              )}
              <label className="form-label">
                {t.phase3.oxygen.locationNote}
                <input
                  className="form-input"
                  value={movLocation}
                  onChange={(e) => setMovLocation(e.target.value)}
                />
              </label>
              <label className="form-label">
                {t.phase3.oxygen.pressureBar}
                <input
                  type="number"
                  step="0.1"
                  className="form-input"
                  value={movPressure}
                  onChange={(e) => setMovPressure(e.target.value)}
                />
              </label>
              <label className="form-label">
                {t.phase3.oxygen.volumeLiters}
                <input
                  type="number"
                  step="0.1"
                  className="form-input"
                  value={movVolume}
                  onChange={(e) => setMovVolume(e.target.value)}
                />
              </label>
              <label className="form-label">
                {t.phase3.pharmacy.reason} {movType === 'RETURN' && movToStatus === 'DAMAGED' ? '*' : ''}
                <input
                  className="form-input"
                  value={movReason}
                  onChange={(e) => setMovReason(e.target.value)}
                />
              </label>
            </div>
            {movType === 'TRANSFER' && movDestFacilityId !== '' && Number(movDestFacilityId) !== activeCylinder.facility_id && (
              <div className="alert alert-info" style={{ marginTop: '0.75rem', marginBottom: 0 }}>
                {t.phase3.oxygen.crossFacilityTransferHint}
              </div>
            )}
            <div className="action-row" style={{ marginTop: '0.75rem' }}>
              <button type="submit" className="btn btn-primary btn-sm" disabled={saving}>
                {saving ? t.common.saving : t.common.save}
              </button>
              <button
                type="button"
                className="btn btn-secondary btn-sm"
                onClick={() => setActiveCylinder(null)}
              >
                {t.common.cancel}
              </button>
            </div>
          </form>
        )}

        {historyCylinder && (
          <div className="subform-box" style={{ marginBottom: '1rem' }}>
            <div className="section-header-row">
              <h4 style={{ margin: 0 }}>
                {t.phase3.oxygen.historyTitle} — {historyCylinder.serial_number}
              </h4>
              <button
                type="button"
                className="btn btn-secondary btn-sm"
                onClick={() => setHistoryCylinder(null)}
              >
                {t.common.cancel}
              </button>
            </div>
            <table className="data-table" style={{ marginTop: '0.5rem' }}>
              <thead>
                <tr>
                  <th>{t.phase3.warehouse.ledgerReference}</th>
                  <th>{t.phase3.pharmacy.movementType}</th>
                  <th>{t.needs.status}</th>
                  <th>{t.phase3.pharmacy.reason}</th>
                </tr>
              </thead>
              <tbody>
                {(historyCylinder.movements ?? []).map((m) => (
                  <tr key={m.id}>
                    <td><code>{m.reference_code}</code></td>
                    <td>
                      {t.phase3.enums.oxygenMovements[m.movement_type] ?? m.movement_type}
                      {m.from_facility && m.to_facility && m.from_facility.id !== m.to_facility.id && (
                        <div className="muted-text" style={{ fontSize: '0.8em' }}>
                          {language === 'ar' ? m.from_facility.name_ar : m.from_facility.name_en} →{' '}
                          {language === 'ar' ? m.to_facility.name_ar : m.to_facility.name_en}
                        </div>
                      )}
                    </td>
                    <td>
                      {t.phase3.enums.oxygenStatuses[m.from_status]} → {t.phase3.enums.oxygenStatuses[m.to_status]}
                    </td>
                    <td>{m.reason ?? '-'}</td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        )}

        {loading ? (
          <LoadingState />
        ) : cylinders.length === 0 ? (
          <p className="muted-text">{t.common.noData}</p>
        ) : (
          <div className="table-responsive">
            <table className="data-table">
              <thead>
                <tr>
                  <th>{t.phase3.oxygen.serialNumber}</th>
                  <th>{t.phase3.warehouse.linkedFacility}</th>
                  <th>{t.phase3.oxygen.capacityLiters}</th>
                  <th>{t.needs.status}</th>
                  <th>{t.phase3.oxygen.locationNote}</th>
                  <th>{t.common.actions}</th>
                </tr>
              </thead>
              <tbody>
                {cylinders.map((c) => (
                  <tr key={c.id}>
                    <td><code>{c.serial_number}</code></td>
                    <td>{c.facility ? (language === 'ar' ? c.facility.name_ar : c.facility.name_en) : '-'}</td>
                    <td>{c.capacity_liters}</td>
                    <td>{t.phase3.enums.oxygenStatuses[c.status] ?? c.status}</td>
                    <td>{c.current_location_note ?? '-'}</td>
                    <td className="action-row">
                      <button
                        type="button"
                        className="btn btn-primary btn-sm"
                        onClick={() => {
                          setActiveCylinder(c);
                          setMovLocation(c.current_location_note ?? '');
                          setMovReason('');
                          setMovToStatus('EMPTY');
                          setMovDestFacilityId('');
                          setMovDestDeptId('');
                          setMovDestWarehouseId('');
                        }}
                      >
                        {t.phase3.oxygen.transitionAction}
                      </button>
                      <button
                        type="button"
                        className="btn btn-secondary btn-sm"
                        onClick={() => void openHistory(c.id)}
                      >
                        {t.phase3.oxygen.historyTitle}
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
    </div>
  );
};

export default OxygenPage;
