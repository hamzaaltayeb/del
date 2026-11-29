import {
  ApiResponse,
  FacilityDiagnosticTest,
  InventoryAlertsResponse,
  InventoryBatch,
  InventoryItemType,
  LabAvailabilityStatus,
  LabSupplyCategory,
  LabSupplyItem,
  MedicineReference,
  OxygenCylinder,
  OxygenCylinderStatus,
  OxygenMovementType,
  OxygenSummaryCounts,
  StockLedgerEntry,
  StockMovementType,
  Warehouse,
  WarehouseDetailResponse,
  WarehouseTransfer,
  WarehouseType,
} from '../types/api';
import { apiRequest } from './apiClient';

function toQueryString(params: Record<string, string | number | boolean | undefined>): string {
  const search = new URLSearchParams();
  Object.entries(params).forEach(([key, value]) => {
    if (value !== undefined && value !== '') {
      search.set(key, String(value));
    }
  });
  const encoded = search.toString();
  return encoded ? `?${encoded}` : '';
}

export interface WarehousePayload {
  code: string;
  name_ar: string;
  name_en?: string | null;
  warehouse_type: WarehouseType;
  facility_id?: number | null;
  locality_id?: number | null;
  facility_department_id?: number | null;
  is_active?: boolean;
  notes?: string | null;
}

export interface ReceiveBatchPayload {
  warehouse_id: number;
  item_type: InventoryItemType;
  medicine_catalog_id?: number | null;
  lab_supply_catalog_id?: number | null;
  batch_number: string;
  unit_of_measure?: string;
  quantity_received: number;
  low_stock_threshold?: number;
  manufacturing_date?: string | null;
  expiry_date?: string | null;
  receiving_reference?: string | null;
  supplier_name?: string | null;
  storage_location?: string | null;
  reason?: string | null;
}

export interface IssueFefoPayload {
  warehouse_id: number;
  item_type: InventoryItemType;
  medicine_catalog_id?: number | null;
  lab_supply_catalog_id?: number | null;
  quantity: number;
  destination_facility_id?: number | null;
  destination_department_id?: number | null;
  reason?: string | null;
  allow_expired_exception?: boolean;
  allow_cross_facility_emergency?: boolean;
}

export async function listWarehouses(params: {
  page?: number;
  per_page?: number;
  facility_id?: number | '';
  warehouse_type?: string;
  is_active?: boolean | '';
  q?: string;
}): Promise<ApiResponse<Warehouse[]>> {
  return apiRequest<Warehouse[]>(`/warehouses${toQueryString(params)}`);
}

export async function getWarehouseDetail(id: number): Promise<WarehouseDetailResponse> {
  const res = await apiRequest<WarehouseDetailResponse>(`/warehouses/${id}`);
  return res.data;
}

export async function createWarehouse(payload: WarehousePayload): Promise<Warehouse> {
  const res = await apiRequest<Warehouse>('/warehouses', {
    method: 'POST',
    body: payload,
  });
  return res.data;
}

export async function updateWarehouse(
  id: number,
  payload: Partial<Pick<WarehousePayload, 'name_ar' | 'name_en' | 'warehouse_type' | 'locality_id' | 'is_active' | 'notes'>>
): Promise<Warehouse> {
  const res = await apiRequest<Warehouse>(`/warehouses/${id}`, {
    method: 'PUT',
    body: payload,
  });
  return res.data;
}

export async function deleteWarehouse(id: number): Promise<void> {
  await apiRequest<{ deleted: boolean }>(`/warehouses/${id}`, { method: 'DELETE' });
}

export async function listInventoryBatches(params: {
  page?: number;
  per_page?: number;
  warehouse_id?: number | '';
  facility_id?: number | '';
  item_type?: InventoryItemType | '';
  expiry_status?: string;
  low_stock_only?: boolean;
  q?: string;
}): Promise<ApiResponse<InventoryBatch[]>> {
  return apiRequest<InventoryBatch[]>(`/inventory/batches${toQueryString(params)}`);
}

export async function getInventoryAlerts(params: {
  warehouse_id?: number | '';
  item_type?: InventoryItemType | '';
  days?: number;
}): Promise<InventoryAlertsResponse> {
  const res = await apiRequest<InventoryAlertsResponse>(`/inventory/alerts${toQueryString(params)}`);
  return res.data;
}

export async function receiveInventoryBatch(payload: ReceiveBatchPayload): Promise<InventoryBatch> {
  const res = await apiRequest<InventoryBatch>('/inventory/receive', {
    method: 'POST',
    body: payload,
  });
  return res.data;
}

export async function issueStockFefo(payload: IssueFefoPayload): Promise<{
  reference_code: string;
  is_cross_facility_emergency?: boolean;
  total_issued: number;
  allocations: Array<{
    batch_id: number;
    batch_number: string;
    expiry_date: string | null;
    quantity_issued: number;
    balance_after: number;
  }>;
}> {
  const res = await apiRequest<{
    reference_code: string;
    is_cross_facility_emergency?: boolean;
    total_issued: number;
    allocations: Array<{
      batch_id: number;
      batch_number: string;
      expiry_date: string | null;
      quantity_issued: number;
      balance_after: number;
    }>;
  }>('/inventory/issue-fefo', {
    method: 'POST',
    body: payload,
  });
  return res.data;
}

export async function recordBatchMovement(
  batchId: number,
  payload: {
    movement_type: Extract<StockMovementType, 'RETURN' | 'ADJUSTMENT' | 'LOSS_DAMAGE' | 'EXPIRY_DISPOSAL'>;
    quantity: number;
    reason: string;
  }
): Promise<StockLedgerEntry> {
  const res = await apiRequest<StockLedgerEntry>(`/inventory/batches/${batchId}/movement`, {
    method: 'POST',
    body: payload,
  });
  return res.data;
}

export async function listStockLedger(params: {
  page?: number;
  per_page?: number;
  warehouse_id?: number | '';
  item_type?: InventoryItemType | '';
  movement_type?: string;
}): Promise<ApiResponse<StockLedgerEntry[]>> {
  return apiRequest<StockLedgerEntry[]>(`/inventory/ledger${toQueryString(params)}`);
}

export async function listLabSupplies(): Promise<LabSupplyItem[]> {
  const res = await apiRequest<LabSupplyItem[]>('/lab-supplies');
  return res.data;
}

export async function createLabSupplyCatalog(payload: {
  code: string;
  name_ar: string;
  name_en?: string | null;
  category: LabSupplyCategory;
  unit_of_measure: string;
}): Promise<LabSupplyItem> {
  const res = await apiRequest<LabSupplyItem>('/lab-supplies', {
    method: 'POST',
    body: payload,
  });
  return res.data;
}

export async function createMedicineCatalog(payload: {
  code: string;
  generic_name_ar: string;
  generic_name_en: string;
  dosage_form: string;
  strength: string;
}): Promise<MedicineReference> {
  const res = await apiRequest<MedicineReference>('/medicines', {
    method: 'POST',
    body: payload,
  });
  return res.data;
}

export async function listWarehouseTransfers(params: {
  page?: number;
  per_page?: number;
  status?: string;
}): Promise<ApiResponse<WarehouseTransfer[]>> {
  return apiRequest<WarehouseTransfer[]>(`/warehouse-transfers${toQueryString(params)}`);
}

export async function dispatchWarehouseTransfer(payload: {
  source_warehouse_id: number;
  destination_warehouse_id: number;
  notes?: string | null;
  items: Array<{ source_batch_id: number; quantity: number }>;
}): Promise<WarehouseTransfer> {
  const res = await apiRequest<WarehouseTransfer>('/warehouse-transfers', {
    method: 'POST',
    body: payload,
  });
  return res.data;
}

export async function confirmWarehouseTransferReceipt(
  transferId: number,
  payload: {
    discrepancy_notes?: string | null;
    items: Array<{
      transfer_item_id: number;
      quantity_received: number;
      discrepancy_reason?: string | null;
    }>;
  }
): Promise<WarehouseTransfer> {
  const res = await apiRequest<WarehouseTransfer>(`/warehouse-transfers/${transferId}/confirm-receipt`, {
    method: 'POST',
    body: payload,
  });
  return res.data;
}

export async function cancelWarehouseTransfer(transferId: number, reason: string): Promise<WarehouseTransfer> {
  const res = await apiRequest<WarehouseTransfer>(`/warehouse-transfers/${transferId}/cancel`, {
    method: 'POST',
    body: { reason },
  });
  return res.data;
}

export async function listFacilityLabTests(facilityId: number): Promise<FacilityDiagnosticTest[]> {
  const res = await apiRequest<FacilityDiagnosticTest[]>(`/facilities/${facilityId}/lab-tests`);
  return res.data;
}

export async function createFacilityLabTest(
  facilityId: number,
  payload: {
    diagnostic_test_catalog_id: number;
    facility_department_id?: number | null;
    facility_equipment_id?: number | null;
    required_lab_supply_id?: number | null;
    is_available?: boolean;
    availability_status: LabAvailabilityStatus;
    notes?: string | null;
  }
): Promise<FacilityDiagnosticTest> {
  const res = await apiRequest<FacilityDiagnosticTest>(`/facilities/${facilityId}/lab-tests`, {
    method: 'POST',
    body: payload,
  });
  return res.data;
}

export async function updateFacilityLabTest(
  facilityId: number,
  labTestId: number,
  payload: {
    facility_department_id?: number | null;
    facility_equipment_id?: number | null;
    required_lab_supply_id?: number | null;
    is_available?: boolean;
    availability_status?: LabAvailabilityStatus;
    notes?: string | null;
  }
): Promise<FacilityDiagnosticTest> {
  const res = await apiRequest<FacilityDiagnosticTest>(`/facilities/${facilityId}/lab-tests/${labTestId}`, {
    method: 'PUT',
    body: payload,
  });
  return res.data;
}

export async function deleteFacilityLabTest(facilityId: number, labTestId: number): Promise<void> {
  await apiRequest<{ deleted: boolean }>(`/facilities/${facilityId}/lab-tests/${labTestId}`, {
    method: 'DELETE',
  });
}

export interface OxygenCylinderListResponse extends ApiResponse<OxygenCylinder[]> {
  summary: OxygenSummaryCounts;
}

export async function listOxygenCylinders(params: {
  page?: number;
  per_page?: number;
  facility_id?: number | '';
  status?: OxygenCylinderStatus | '';
  q?: string;
}): Promise<OxygenCylinderListResponse> {
  return apiRequest<OxygenCylinder[]>(`/oxygen-cylinders${toQueryString(params)}`) as Promise<OxygenCylinderListResponse>;
}

export async function registerOxygenCylinder(payload: {
  facility_id: number;
  warehouse_id?: number | null;
  facility_department_id?: number | null;
  serial_number: string;
  capacity_liters: number;
  status?: 'FULL' | 'EMPTY';
  current_location_note?: string | null;
  notes?: string | null;
}): Promise<OxygenCylinder> {
  const res = await apiRequest<OxygenCylinder>('/oxygen-cylinders', {
    method: 'POST',
    body: payload,
  });
  return res.data;
}

export async function getOxygenCylinder(id: number): Promise<OxygenCylinder> {
  const res = await apiRequest<OxygenCylinder>(`/oxygen-cylinders/${id}`);
  return res.data;
}

export async function transitionOxygenCylinder(
  id: number,
  payload: {
    movement_type: Exclude<OxygenMovementType, 'RECEIVE'>;
    to_status?: OxygenCylinderStatus;
    to_facility_id?: number | null;
    to_department_id?: number | null;
    warehouse_id?: number | null;
    current_location_note?: string | null;
    pressure_bar?: number | null;
    volume_liters?: number | null;
    reason?: string | null;
  }
): Promise<OxygenCylinder> {
  const res = await apiRequest<OxygenCylinder>(`/oxygen-cylinders/${id}/transition`, {
    method: 'POST',
    body: payload,
  });
  return res.data;
}
