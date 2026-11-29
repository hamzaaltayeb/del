import React, { useCallback, useEffect, useState } from 'react';
import { LoadingState } from '../../../components/LoadingState';
import { Pagination } from '../../../components/Pagination';
import { useAuth } from '../../../contexts/AuthContext';
import { useI18n } from '../../../contexts/I18nContext';
import { fetchFacilities, fetchFacilityDepartments, fetchFacilityEquipment } from '../../../services/facilityService';
import {
  createFacilityLabTest,
  createLabSupplyCatalog,
  deleteFacilityLabTest,
  issueStockFefo,
  listFacilityLabTests,
  listInventoryBatches,
  listLabSupplies,
  listWarehouses,
  receiveInventoryBatch,
  updateFacilityLabTest,
} from '../../../services/phase3Service';
import { fetchDiagnosticTests } from '../../../services/referenceService';
import {
  DiagnosticTestReference,
  FacilityDepartment,
  FacilityDiagnosticTest,
  FacilityEquipment,
  HealthFacility,
  InventoryBatch,
  LabAvailabilityStatus,
  LabSupplyCategory,
  LabSupplyItem,
  PaginationMeta,
  Warehouse,
} from '../../../types/api';

type LabTab = 'tests' | 'supplies';

export const LaboratoryPage: React.FC = () => {
  const { t, language } = useI18n();
  const { user } = useAuth();
  const isAdmin = user?.role === 'SYSTEM_ADMIN';

  const [tab, setTab] = useState<LabTab>('tests');
  const [facilities, setFacilities] = useState<HealthFacility[]>([]);
  const [selectedFacilityId, setSelectedFacilityId] = useState<number | ''>('');
  const [departments, setDepartments] = useState<FacilityDepartment[]>([]);
  const [equipment, setEquipment] = useState<FacilityEquipment[]>([]);
  const [diagCatalog, setDiagCatalog] = useState<DiagnosticTestReference[]>([]);
  const [labSupplies, setLabSupplies] = useState<LabSupplyItem[]>([]);
  const [facilityTests, setFacilityTests] = useState<FacilityDiagnosticTest[]>([]);

  const [warehouses, setWarehouses] = useState<Warehouse[]>([]);
  const [supplyBatches, setSupplyBatches] = useState<InventoryBatch[]>([]);
  const [supplyMeta, setSupplyMeta] = useState<PaginationMeta | null>(null);
  const [supplyPage, setSupplyPage] = useState(1);

  const [loading, setLoading] = useState(true);
  const [saving, setSaving] = useState(false);
  const [error, setError] = useState('');
  const [successMsg, setSuccessMsg] = useState('');

  // Facility test form
  const [testCatalogId, setTestCatalogId] = useState<number | ''>('');
  const [testDeptId, setTestDeptId] = useState<number | ''>('');
  const [testEquipId, setTestEquipId] = useState<number | ''>('');
  const [testReagentId, setTestReagentId] = useState<number | ''>('');
  const [testStatus, setTestStatus] = useState<LabAvailabilityStatus>('AVAILABLE');

  // Edit existing facility test mapping
  const [editingTest, setEditingTest] = useState<FacilityDiagnosticTest | null>(null);
  const [editTestDeptId, setEditTestDeptId] = useState<number | ''>('');
  const [editTestEquipId, setEditTestEquipId] = useState<number | ''>('');
  const [editTestReagentId, setEditTestReagentId] = useState<number | ''>('');
  const [editTestStatus, setEditTestStatus] = useState<LabAvailabilityStatus>('AVAILABLE');
  const [editTestNotes, setEditTestNotes] = useState('');

  // Extend lab supply catalog
  const [supCode, setSupCode] = useState('');
  const [supNameAr, setSupNameAr] = useState('');
  const [supNameEn, setSupNameEn] = useState('');
  const [supCategory, setSupCategory] = useState<LabSupplyCategory>('REAGENT');
  const [supUnit, setSupUnit] = useState('KIT');

  // Receive lab supply batch
  const [rcvWhId, setRcvWhId] = useState<number | ''>('');
  const [rcvSupId, setRcvSupId] = useState<number | ''>('');
  const [rcvBatchNo, setRcvBatchNo] = useState('');
  const [rcvQty, setRcvQty] = useState(10);
  const [rcvExpDate, setRcvExpDate] = useState('');

  // Issue/consume lab supply
  const [issWhId, setIssWhId] = useState<number | ''>('');
  const [issSupId, setIssSupId] = useState<number | ''>('');
  const [issQty, setIssQty] = useState(1);
  const [issDestFacilityId, setIssDestFacilityId] = useState<number | ''>('');
  const [issDestDeptId, setIssDestDeptId] = useState<number | ''>('');
  const [issDestDepts, setIssDestDepts] = useState<FacilityDepartment[]>([]);
  const [issAllowCrossFacilityEmergency, setIssAllowCrossFacilityEmergency] = useState(false);
  const [issReason, setIssReason] = useState('');

  const loadSupplyBatches = useCallback(async () => {
    try {
      const batchRes = await listInventoryBatches({
        page: supplyPage,
        per_page: 15,
        item_type: 'LAB_SUPPLY',
      });
      setSupplyBatches(batchRes.data);
      setSupplyMeta(batchRes.meta ?? null);
    } catch (err) {
      setError(err instanceof Error ? err.message : t.common.unexpectedError);
    }
  }, [supplyPage, t.common.unexpectedError]);

  const loadBootstrap = useCallback(async () => {
    setLoading(true);
    try {
      const [facRes, diagRes, supRes, whRes] = await Promise.all([
        fetchFacilities({ per_page: 100 }),
        fetchDiagnosticTests(),
        listLabSupplies(),
        listWarehouses({ per_page: 100 }),
      ]);
      setFacilities(facRes.data);
      setDiagCatalog(diagRes);
      setLabSupplies(supRes);
      setWarehouses(whRes.data);
      if (facRes.data.length > 0 && selectedFacilityId === '') {
        setSelectedFacilityId(facRes.data[0].id);
      }
    } catch (err) {
      setError(err instanceof Error ? err.message : t.common.unexpectedError);
    } finally {
      setLoading(false);
    }
  }, [selectedFacilityId, t.common.unexpectedError]);

  const loadFacilityLab = useCallback(async () => {
    if (selectedFacilityId === '') return;
    try {
      const facId = Number(selectedFacilityId);
      const [deptsRes, equipRes, testsRes] = await Promise.all([
        fetchFacilityDepartments(facId),
        fetchFacilityEquipment(facId, { per_page: 100 }),
        listFacilityLabTests(facId),
      ]);
      setDepartments(deptsRes);
      setEquipment(equipRes.data);
      setFacilityTests(testsRes);
    } catch (err) {
      setError(err instanceof Error ? err.message : t.common.unexpectedError);
    }
  }, [selectedFacilityId, t.common.unexpectedError]);

  useEffect(() => {
    void loadBootstrap();
  }, [loadBootstrap]);

  useEffect(() => {
    void loadSupplyBatches();
  }, [loadSupplyBatches]);

  useEffect(() => {
    void loadFacilityLab();
  }, [loadFacilityLab]);

  useEffect(() => {
    if (issDestFacilityId === '') {
      setIssDestDepts([]);
      setIssDestDeptId('');
      return;
    }
    void fetchFacilityDepartments(Number(issDestFacilityId))
      .then((depts) => setIssDestDepts(depts))
      .catch(() => setIssDestDepts([]));
  }, [issDestFacilityId]);

  const handleAddFacilityTest = async (e: React.FormEvent) => {
    e.preventDefault();
    if (selectedFacilityId === '' || testCatalogId === '') return;
    setError('');
    setSuccessMsg('');
    setSaving(true);
    try {
      await createFacilityLabTest(Number(selectedFacilityId), {
        diagnostic_test_catalog_id: Number(testCatalogId),
        facility_department_id: testDeptId === '' ? null : Number(testDeptId),
        facility_equipment_id: testEquipId === '' ? null : Number(testEquipId),
        required_lab_supply_id: testReagentId === '' ? null : Number(testReagentId),
        availability_status: testStatus,
      });
      setTestCatalogId('');
      setSuccessMsg(t.common.savedSuccess);
      await loadFacilityLab();
    } catch (err) {
      setError(err instanceof Error ? err.message : t.common.unexpectedError);
    } finally {
      setSaving(false);
    }
  };

  const handleStatusChange = async (test: FacilityDiagnosticTest, nextStatus: LabAvailabilityStatus) => {
    if (selectedFacilityId === '') return;
    setError('');
    setSuccessMsg('');
    try {
      await updateFacilityLabTest(Number(selectedFacilityId), test.id, {
        availability_status: nextStatus,
        is_available: nextStatus === 'AVAILABLE' || nextStatus === 'LIMITED',
      });
      setSuccessMsg(t.common.savedSuccess);
      await loadFacilityLab();
    } catch (err) {
      setError(err instanceof Error ? err.message : t.common.unexpectedError);
    }
  };

  const startEditFacilityTest = (test: FacilityDiagnosticTest) => {
    setEditingTest(test);
    setEditTestDeptId(test.facility_department_id ?? '');
    setEditTestEquipId(test.facility_equipment_id ?? '');
    setEditTestReagentId(test.required_lab_supply_id ?? '');
    setEditTestStatus(test.availability_status);
    setEditTestNotes(test.notes ?? '');
  };

  const handleUpdateFacilityTest = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!editingTest || selectedFacilityId === '') return;
    setError('');
    setSuccessMsg('');
    setSaving(true);
    try {
      await updateFacilityLabTest(Number(selectedFacilityId), editingTest.id, {
        facility_department_id: editTestDeptId === '' ? null : Number(editTestDeptId),
        facility_equipment_id: editTestEquipId === '' ? null : Number(editTestEquipId),
        required_lab_supply_id: editTestReagentId === '' ? null : Number(editTestReagentId),
        availability_status: editTestStatus,
        is_available: editTestStatus === 'AVAILABLE' || editTestStatus === 'LIMITED',
        notes: editTestNotes.trim() || null,
      });
      setEditingTest(null);
      setSuccessMsg(t.common.savedSuccess);
      await loadFacilityLab();
    } catch (err) {
      setError(err instanceof Error ? err.message : t.common.unexpectedError);
    } finally {
      setSaving(false);
    }
  };

  const handleDeleteFacilityTest = async (id: number) => {
    if (selectedFacilityId === '' || !window.confirm(t.common.confirmDelete)) return;
    setError('');
    try {
      await deleteFacilityLabTest(Number(selectedFacilityId), id);
      await loadFacilityLab();
    } catch (err) {
      setError(err instanceof Error ? err.message : t.common.unexpectedError);
    }
  };

  const handleAddSupplyCatalog = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!supCode.trim() || !supNameAr.trim()) return;
    setError('');
    setSuccessMsg('');
    setSaving(true);
    try {
      await createLabSupplyCatalog({
        code: supCode.trim(),
        name_ar: supNameAr.trim(),
        name_en: supNameEn.trim() || null,
        category: supCategory,
        unit_of_measure: supUnit.trim() || 'KIT',
      });
      setSupCode('');
      setSupNameAr('');
      setSupNameEn('');
      setSuccessMsg(t.common.savedSuccess);
      setLabSupplies(await listLabSupplies());
    } catch (err) {
      setError(err instanceof Error ? err.message : t.common.unexpectedError);
    } finally {
      setSaving(false);
    }
  };

  const handleReceiveSupply = async (e: React.FormEvent) => {
    e.preventDefault();
    if (rcvWhId === '' || rcvSupId === '' || !rcvBatchNo.trim() || rcvQty <= 0) return;
    setError('');
    setSuccessMsg('');
    setSaving(true);
    try {
      await receiveInventoryBatch({
        warehouse_id: Number(rcvWhId),
        item_type: 'LAB_SUPPLY',
        lab_supply_catalog_id: Number(rcvSupId),
        batch_number: rcvBatchNo.trim(),
        quantity_received: rcvQty,
        expiry_date: rcvExpDate || null,
      });
      setRcvBatchNo('');
      setSuccessMsg(t.common.savedSuccess);
      await loadSupplyBatches();
    } catch (err) {
      setError(err instanceof Error ? err.message : t.common.unexpectedError);
    } finally {
      setSaving(false);
    }
  };

  const handleConsumeSupply = async (e: React.FormEvent) => {
    e.preventDefault();
    if (issWhId === '' || issSupId === '' || issQty <= 0) return;
    setError('');
    setSuccessMsg('');
    setSaving(true);
    try {
      await issueStockFefo({
        warehouse_id: Number(issWhId),
        item_type: 'LAB_SUPPLY',
        lab_supply_catalog_id: Number(issSupId),
        quantity: issQty,
        destination_facility_id: issDestFacilityId === '' ? null : Number(issDestFacilityId),
        destination_department_id: issDestDeptId === '' ? null : Number(issDestDeptId),
        reason: issReason.trim() || 'Laboratory consumption',
        allow_cross_facility_emergency: isAdmin && issAllowCrossFacilityEmergency,
      });
      setIssReason('');
      setIssAllowCrossFacilityEmergency(false);
      setSuccessMsg(t.common.savedSuccess);
      await loadSupplyBatches();
    } catch (err) {
      setError(err instanceof Error ? err.message : t.common.unexpectedError);
    } finally {
      setSaving(false);
    }
  };

  return (
    <div className="page-stack">
      <div className="section-header-row">
        <div>
          <h1 className="page-title">{t.phase3.laboratory.title}</h1>
          <p className="page-subtitle">{t.phase3.laboratory.subtitle}</p>
        </div>
      </div>

      <div className="alert alert-info">{t.phase3.laboratory.noPatientNotice}</div>

      <div className="tabs-bar">
        <button
          type="button"
          className={`tab-btn${tab === 'tests' ? ' active' : ''}`}
          onClick={() => setTab('tests')}
        >
          {t.phase3.laboratory.testsTab}
        </button>
        <button
          type="button"
          className={`tab-btn${tab === 'supplies' ? ' active' : ''}`}
          onClick={() => setTab('supplies')}
        >
          {t.phase3.laboratory.suppliesTab}
        </button>
      </div>

      {error && <div className="alert alert-danger">{error}</div>}
      {successMsg && <div className="alert alert-success">{successMsg}</div>}

      {tab === 'tests' && (
        <section className="card">
          <div className="filter-bar">
            <label className="form-label" style={{ minWidth: '260px' }}>
              {t.phase3.laboratory.selectFacility}
              <select
                className="form-input"
                value={selectedFacilityId}
                onChange={(e) => setSelectedFacilityId(e.target.value ? Number(e.target.value) : '')}
              >
                <option value="">--</option>
                {facilities.map((f) => (
                  <option key={f.id} value={f.id}>
                    {language === 'ar' ? f.name_ar : f.name_en}
                  </option>
                ))}
              </select>
            </label>
          </div>

          {selectedFacilityId !== '' && (
            <form onSubmit={handleAddFacilityTest} className="subform-box" style={{ marginBottom: '1rem' }}>
              <h4 style={{ marginTop: 0 }}>{t.phase3.laboratory.addFacilityTest}</h4>
              <div className="form-grid">
                <label className="form-label">
                  {t.phase3.laboratory.selectTest} *
                  <select
                    className="form-input"
                    value={testCatalogId}
                    onChange={(e) => setTestCatalogId(e.target.value ? Number(e.target.value) : '')}
                    required
                  >
                    <option value="">--</option>
                    {diagCatalog.map((d) => (
                      <option key={d.id} value={d.id}>
                        {language === 'ar' ? d.name_ar : d.name_en} ({d.category})
                      </option>
                    ))}
                  </select>
                </label>
                <label className="form-label">
                  {t.phase3.laboratory.linkedDepartment}
                  <select
                    className="form-input"
                    value={testDeptId}
                    onChange={(e) => setTestDeptId(e.target.value ? Number(e.target.value) : '')}
                  >
                    <option value="">--</option>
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
                </label>
                <label className="form-label">
                  {t.phase3.laboratory.linkedEquipment}
                  <select
                    className="form-input"
                    value={testEquipId}
                    onChange={(e) => setTestEquipId(e.target.value ? Number(e.target.value) : '')}
                  >
                    <option value="">--</option>
                    {equipment.map((eq) => (
                      <option key={eq.id} value={eq.id}>
                        {language === 'ar' ? eq.name_ar : eq.name_en || eq.name_ar} ({eq.condition_status})
                      </option>
                    ))}
                  </select>
                </label>
                <label className="form-label">
                  {t.phase3.laboratory.requiredReagent}
                  <select
                    className="form-input"
                    value={testReagentId}
                    onChange={(e) => setTestReagentId(e.target.value ? Number(e.target.value) : '')}
                  >
                    <option value="">--</option>
                    {labSupplies.map((s) => (
                      <option key={s.id} value={s.id}>
                        {language === 'ar' ? s.name_ar : s.name_en || s.name_ar}
                      </option>
                    ))}
                  </select>
                </label>
                <label className="form-label">
                  {t.phase3.laboratory.availabilityStatus}
                  <select
                    className="form-input"
                    value={testStatus}
                    onChange={(e) => setTestStatus(e.target.value as LabAvailabilityStatus)}
                  >
                    {Object.entries(t.phase3.enums.labStatuses).map(([val, lbl]) => (
                      <option key={val} value={val}>
                        {lbl}
                      </option>
                    ))}
                  </select>
                </label>
              </div>
              <div className="action-row" style={{ marginTop: '0.75rem' }}>
                <button type="submit" className="btn btn-primary btn-sm" disabled={saving} data-testid="facilitytest-create-save">
                  {saving ? t.common.saving : t.common.create}
                </button>
              </div>
            </form>
          )}

          {editingTest && selectedFacilityId !== '' && (
            <form onSubmit={handleUpdateFacilityTest} className="subform-box" style={{ marginBottom: '1rem' }}>
              <h4 style={{ marginTop: 0 }}>
                {t.phase3.laboratory.editTest} —{' '}
                {editingTest.diagnostic_test
                  ? language === 'ar'
                    ? editingTest.diagnostic_test.name_ar
                    : editingTest.diagnostic_test.name_en
                  : editingTest.diagnostic_test_catalog_id}
              </h4>
              <div className="form-grid">
                <label className="form-label">
                  {t.phase3.laboratory.linkedDepartment}
                  <select
                    className="form-input"
                    value={editTestDeptId}
                    onChange={(e) => setEditTestDeptId(e.target.value ? Number(e.target.value) : '')}
                  >
                    <option value="">--</option>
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
                </label>
                <label className="form-label">
                  {t.phase3.laboratory.linkedEquipment}
                  <select
                    className="form-input"
                    value={editTestEquipId}
                    onChange={(e) => setEditTestEquipId(e.target.value ? Number(e.target.value) : '')}
                  >
                    <option value="">--</option>
                    {equipment.map((eq) => (
                      <option key={eq.id} value={eq.id}>
                        {language === 'ar' ? eq.name_ar : eq.name_en || eq.name_ar} ({eq.condition_status})
                      </option>
                    ))}
                  </select>
                </label>
                <label className="form-label">
                  {t.phase3.laboratory.requiredReagent}
                  <select
                    className="form-input"
                    value={editTestReagentId}
                    onChange={(e) => setEditTestReagentId(e.target.value ? Number(e.target.value) : '')}
                  >
                    <option value="">--</option>
                    {labSupplies.map((s) => (
                      <option key={s.id} value={s.id}>
                        {language === 'ar' ? s.name_ar : s.name_en || s.name_ar}
                      </option>
                    ))}
                  </select>
                </label>
                <label className="form-label">
                  {t.phase3.laboratory.availabilityStatus}
                  <select
                    className="form-input"
                    value={editTestStatus}
                    onChange={(e) => setEditTestStatus(e.target.value as LabAvailabilityStatus)}
                  >
                    {Object.entries(t.phase3.enums.labStatuses).map(([val, lbl]) => (
                      <option key={val} value={val}>
                        {lbl}
                      </option>
                    ))}
                  </select>
                </label>
                <label className="form-label">
                  {t.facilities.notes}
                  <input
                    className="form-input"
                    value={editTestNotes}
                    onChange={(e) => setEditTestNotes(e.target.value)}
                  />
                </label>
              </div>
              <div className="action-row" style={{ marginTop: '0.75rem' }}>
                <button type="submit" className="btn btn-primary btn-sm" disabled={saving} data-testid="facilitytest-edit-save">
                  {saving ? t.common.saving : t.common.save}
                </button>
                <button
                  type="button"
                  className="btn btn-secondary btn-sm"
                  onClick={() => setEditingTest(null)}
                >
                  {t.common.cancel}
                </button>
              </div>
            </form>
          )}

          {loading ? (
            <LoadingState />
          ) : facilityTests.length === 0 ? (
            <p className="muted-text">{t.common.noData}</p>
          ) : (
            <div className="table-responsive">
              <table className="data-table">
                <thead>
                  <tr>
                    <th>{t.phase3.laboratory.selectTest}</th>
                    <th>{t.phase3.laboratory.linkedEquipment}</th>
                    <th>{t.phase3.laboratory.requiredReagent}</th>
                    <th>{t.phase3.laboratory.availabilityStatus}</th>
                    <th>{t.common.actions}</th>
                  </tr>
                </thead>
                <tbody>
                  {facilityTests.map((ft) => (
                    <tr key={ft.id}>
                      <td>
                        {ft.diagnostic_test
                          ? language === 'ar'
                            ? ft.diagnostic_test.name_ar
                            : ft.diagnostic_test.name_en
                          : ft.diagnostic_test_catalog_id}
                      </td>
                      <td>
                        {ft.equipment
                          ? `${language === 'ar' ? ft.equipment.name_ar : ft.equipment.name_en || ft.equipment.name_ar}`
                          : '-'}
                      </td>
                      <td>
                        {ft.required_lab_supply
                          ? language === 'ar'
                            ? ft.required_lab_supply.name_ar
                            : ft.required_lab_supply.name_en || ft.required_lab_supply.name_ar
                          : '-'}
                      </td>
                      <td>
                        <select
                          className="form-input"
                          value={ft.availability_status}
                          onChange={(e) =>
                            void handleStatusChange(ft, e.target.value as LabAvailabilityStatus)
                          }
                        >
                          {Object.entries(t.phase3.enums.labStatuses).map(([val, lbl]) => (
                            <option key={val} value={val}>
                              {lbl}
                            </option>
                          ))}
                        </select>
                      </td>
                      <td className="action-row">
                        <button
                          type="button"
                          className="btn btn-secondary btn-sm"
                          onClick={() => startEditFacilityTest(ft)}
                        >
                          {t.phase3.laboratory.editTest}
                        </button>
                        {isAdmin && (
                          <button
                            type="button"
                            className="btn btn-danger btn-sm"
                            onClick={() => void handleDeleteFacilityTest(ft.id)}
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

      {tab === 'supplies' && (
        <section className="card">
          <h3>{t.phase3.laboratory.addSupplyTitle}</h3>
          <form onSubmit={handleAddSupplyCatalog} className="subform-box" style={{ marginBottom: '1rem' }}>
            <div className="form-grid">
              <label className="form-label">
                {t.facilities.code} *
                <input className="form-input" value={supCode} onChange={(e) => setSupCode(e.target.value)} required />
              </label>
              <label className="form-label">
                {t.facilities.nameAr} *
                <input className="form-input" value={supNameAr} onChange={(e) => setSupNameAr(e.target.value)} required />
              </label>
              <label className="form-label">
                {t.facilities.nameEn}
                <input className="form-input" value={supNameEn} onChange={(e) => setSupNameEn(e.target.value)} />
              </label>
              <label className="form-label">
                {t.phase3.laboratory.supplyCategory}
                <select
                  className="form-input"
                  value={supCategory}
                  onChange={(e) => setSupCategory(e.target.value as LabSupplyCategory)}
                >
                  {Object.entries(t.phase3.enums.labCategories).map(([val, lbl]) => (
                    <option key={val} value={val}>
                      {lbl}
                    </option>
                  ))}
                </select>
              </label>
              <label className="form-label">
                {t.phase3.pharmacy.unitOfMeasure}
                <input className="form-input" value={supUnit} onChange={(e) => setSupUnit(e.target.value)} />
              </label>
            </div>
            <div className="action-row" style={{ marginTop: '0.75rem' }}>
              <button type="submit" className="btn btn-primary btn-sm" disabled={saving}>
                {saving ? t.common.saving : t.common.create}
              </button>
            </div>
          </form>

          <h3>{t.phase3.laboratory.receiveSupplyTitle}</h3>
          <form onSubmit={handleReceiveSupply} className="subform-box" style={{ marginBottom: '1rem' }}>
            <div className="form-grid">
              <label className="form-label">
                {t.phase3.pharmacy.selectWarehouse} *
                <select
                  className="form-input"
                  value={rcvWhId}
                  onChange={(e) => setRcvWhId(e.target.value ? Number(e.target.value) : '')}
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
                {t.phase3.laboratory.requiredReagent} *
                <select
                  className="form-input"
                  value={rcvSupId}
                  onChange={(e) => setRcvSupId(e.target.value ? Number(e.target.value) : '')}
                  required
                >
                  <option value="">--</option>
                  {labSupplies.map((s) => (
                    <option key={s.id} value={s.id}>
                      {language === 'ar' ? s.name_ar : s.name_en || s.name_ar}
                    </option>
                  ))}
                </select>
              </label>
              <label className="form-label">
                {t.phase3.pharmacy.batchNumber} *
                <input className="form-input" value={rcvBatchNo} onChange={(e) => setRcvBatchNo(e.target.value)} required />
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
                {t.phase3.pharmacy.expiryDate}
                <input
                  type="date"
                  className="form-input"
                  value={rcvExpDate}
                  onChange={(e) => setRcvExpDate(e.target.value)}
                />
              </label>
            </div>
            <div className="action-row" style={{ marginTop: '0.75rem' }}>
              <button type="submit" className="btn btn-primary btn-sm" disabled={saving}>
                {saving ? t.common.saving : t.common.save}
              </button>
            </div>
          </form>

          <h3>{t.phase3.laboratory.consumeSupplyTitle}</h3>
          <form onSubmit={handleConsumeSupply} className="subform-box" style={{ marginBottom: '1rem' }}>
            <div className="form-grid">
              <label className="form-label">
                {t.phase3.pharmacy.selectWarehouse} *
                <select
                  className="form-input"
                  value={issWhId}
                  onChange={(e) => setIssWhId(e.target.value ? Number(e.target.value) : '')}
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
                {t.phase3.laboratory.requiredReagent} *
                <select
                  className="form-input"
                  value={issSupId}
                  onChange={(e) => setIssSupId(e.target.value ? Number(e.target.value) : '')}
                  required
                >
                  <option value="">--</option>
                  {labSupplies.map((s) => (
                    <option key={s.id} value={s.id}>
                      {language === 'ar' ? s.name_ar : s.name_en || s.name_ar}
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
                {t.phase3.laboratory.destinationFacility}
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
                {t.phase3.laboratory.destinationDepartment}
                <select
                  className="form-input"
                  value={issDestDeptId}
                  onChange={(e) => setIssDestDeptId(e.target.value ? Number(e.target.value) : '')}
                >
                  <option value="">--</option>
                  {issDestDepts.map((d) => (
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
                <input className="form-input" value={issReason} onChange={(e) => setIssReason(e.target.value)} />
              </label>
            </div>
            {(() => {
              const selectedIssWh = warehouses.find((w) => w.id === Number(issWhId)) ?? null;
              const isCrossFacilityLabIssue = Boolean(
                selectedIssWh?.facility_id &&
                  issDestFacilityId !== '' &&
                  Number(issDestFacilityId) !== selectedIssWh.facility_id
              );
              return (
                <>
                  {isCrossFacilityLabIssue && (
                    <div className="alert alert-warning" style={{ marginTop: '0.75rem' }}>
                      {t.phase3.pharmacy.crossFacilityNotice}
                    </div>
                  )}
                  {isAdmin && (
                    <label className="form-checkbox" style={{ marginTop: '0.75rem' }}>
                      <input
                        type="checkbox"
                        checked={issAllowCrossFacilityEmergency}
                        onChange={(e) => setIssAllowCrossFacilityEmergency(e.target.checked)}
                      />
                      <span>{t.phase3.laboratory.allowCrossFacilityEmergency}</span>
                    </label>
                  )}
                </>
              );
            })()}
            <div className="action-row" style={{ marginTop: '0.75rem' }}>
              <button type="submit" className="btn btn-primary btn-sm" disabled={saving}>
                {saving ? t.common.saving : t.phase3.pharmacy.issueSubmit}
              </button>
            </div>
          </form>

          {supplyBatches.length === 0 ? (
            <p className="muted-text">{t.common.noData}</p>
          ) : (
            <div className="table-responsive">
              <table className="data-table">
                <thead>
                  <tr>
                    <th>{t.phase3.pharmacy.batchNumber}</th>
                    <th>{t.phase3.laboratory.requiredReagent}</th>
                    <th>{t.phase3.pharmacy.selectWarehouse}</th>
                    <th>{t.phase3.pharmacy.quantityRemaining}</th>
                    <th>{t.phase3.pharmacy.expiryDate}</th>
                  </tr>
                </thead>
                <tbody>
                  {supplyBatches.map((b) => (
                    <tr key={b.id}>
                      <td><code>{b.batch_number}</code></td>
                      <td>{b.lab_supply ? (language === 'ar' ? b.lab_supply.name_ar : b.lab_supply.name_en || b.lab_supply.name_ar) : '-'}</td>
                      <td>{b.warehouse ? (language === 'ar' ? b.warehouse.name_ar : b.warehouse.name_en || b.warehouse.name_ar) : '-'}</td>
                      <td>{b.quantity_remaining}</td>
                      <td>{b.expiry_date ?? '-'}</td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
          )}
          {supplyMeta && <Pagination meta={supplyMeta} onPageChange={setSupplyPage} />}
        </section>
      )}
    </div>
  );
};

export default LaboratoryPage;
