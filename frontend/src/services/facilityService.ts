import {
  ApiResponse,
  DepartmentOperationalStatus,
  EquipmentCategory,
  EquipmentCondition,
  FacilityDepartment,
  FacilityEquipment,
  FacilityImage,
  FacilityNeed,
  FacilityType,
  HealthFacility,
  ImageType,
  ImageVisibility,
  NeedCategory,
  NeedPriority,
  NeedStatus,
  OperationalStatus,
  OwnershipType,
  PublicFacilityDetail,
  PublicFacilitySummary,
  PublicationStatus,
} from '../types/api';
import { apiRequest, fetchAuthorizedBlob } from './apiClient';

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

export interface FacilityPayload {
  code: string;
  name_ar: string;
  name_en: string;
  facility_type: FacilityType;
  ownership_type: OwnershipType;
  locality_id: number;
  address_ar?: string | null;
  address_en?: string | null;
  public_phone?: string | null;
  internal_phone?: string | null;
  internal_email?: string | null;
  operational_status: OperationalStatus;
  is_emergency_24_7: boolean;
  total_beds: number;
  icu_beds: number;
  notes?: string | null;
}

export interface FacilityDepartmentPayload {
  department_catalog_id?: number;
  is_active: boolean;
  operational_status: DepartmentOperationalStatus;
  bed_capacity: number;
  service_hours?: string | null;
  is_public_visible: boolean;
  notes?: string | null;
}

export interface FacilityEquipmentPayload {
  facility_department_id?: number | null;
  asset_code?: string | null;
  name_ar: string;
  name_en?: string | null;
  category: EquipmentCategory;
  quantity_total: number;
  quantity_functional: number;
  condition_status: EquipmentCondition;
  manufacturer?: string | null;
  model_number?: string | null;
  serial_number?: string | null;
  last_inspected_at?: string | null;
  notes?: string | null;
}

export interface FacilityNeedPayload {
  facility_department_id?: number | null;
  category: NeedCategory;
  title_ar: string;
  title_en?: string | null;
  description: string;
  priority: NeedPriority;
  requested_quantity: number;
  unit_label?: string | null;
  status?: NeedStatus;
  reported_date: string;
  target_date?: string | null;
  internal_notes?: string | null;
}

export async function fetchPublicFacilities(params: {
  page?: number;
  per_page?: number;
  search?: string;
  locality_id?: number | '';
  facility_type?: FacilityType | '';
  operational_status?: OperationalStatus | '';
}): Promise<ApiResponse<PublicFacilitySummary[]>> {
  const qs = toQueryString({
    page: params.page,
    per_page: params.per_page,
    search: params.search,
    locality_id: params.locality_id === '' ? undefined : params.locality_id,
    facility_type: params.facility_type === '' ? undefined : params.facility_type,
    operational_status: params.operational_status === '' ? undefined : params.operational_status,
  });
  return apiRequest<PublicFacilitySummary[]>(`/public/facilities${qs}`, { skipAuth: true });
}

export async function fetchPublicFacilityDetail(id: number): Promise<PublicFacilityDetail> {
  const res = await apiRequest<PublicFacilityDetail>(`/public/facilities/${id}`, { skipAuth: true });
  return res.data;
}

export async function fetchFacilities(params: {
  page?: number;
  per_page?: number;
  search?: string;
  locality_id?: number | '';
  facility_type?: FacilityType | '';
  publication_status?: PublicationStatus | '';
  operational_status?: OperationalStatus | '';
}): Promise<ApiResponse<HealthFacility[]>> {
  const qs = toQueryString({
    page: params.page,
    per_page: params.per_page,
    search: params.search,
    locality_id: params.locality_id === '' ? undefined : params.locality_id,
    facility_type: params.facility_type === '' ? undefined : params.facility_type,
    publication_status: params.publication_status === '' ? undefined : params.publication_status,
    operational_status: params.operational_status === '' ? undefined : params.operational_status,
  });
  return apiRequest<HealthFacility[]>(`/facilities${qs}`);
}

export async function fetchFacility(id: number): Promise<HealthFacility> {
  const res = await apiRequest<HealthFacility>(`/facilities/${id}`);
  return res.data;
}

export async function createFacility(payload: FacilityPayload): Promise<HealthFacility> {
  const res = await apiRequest<HealthFacility>('/facilities', { method: 'POST', body: payload });
  return res.data;
}

export async function updateFacility(id: number, payload: Partial<FacilityPayload>): Promise<HealthFacility> {
  const res = await apiRequest<HealthFacility>(`/facilities/${id}`, { method: 'PUT', body: payload });
  return res.data;
}

export async function publishFacility(id: number): Promise<HealthFacility> {
  const res = await apiRequest<HealthFacility>(`/facilities/${id}/publish`, { method: 'POST', body: {} });
  return res.data;
}

export async function archiveFacility(id: number, archiveReason?: string): Promise<HealthFacility> {
  const res = await apiRequest<HealthFacility>(`/facilities/${id}/archive`, {
    method: 'POST',
    body: { archive_reason: archiveReason || null },
  });
  return res.data;
}

export async function deleteFacility(id: number): Promise<void> {
  await apiRequest<{ message: string }>(`/facilities/${id}`, { method: 'DELETE' });
}

export async function fetchFacilityDepartments(facilityId: number): Promise<FacilityDepartment[]> {
  const res = await apiRequest<FacilityDepartment[]>(`/facilities/${facilityId}/departments`);
  return res.data;
}

export async function addFacilityDepartment(
  facilityId: number,
  payload: FacilityDepartmentPayload & { department_catalog_id: number }
): Promise<FacilityDepartment> {
  const res = await apiRequest<FacilityDepartment>(`/facilities/${facilityId}/departments`, {
    method: 'POST',
    body: payload,
  });
  return res.data;
}

export async function updateFacilityDepartment(
  facilityId: number,
  departmentId: number,
  payload: FacilityDepartmentPayload
): Promise<FacilityDepartment> {
  const res = await apiRequest<FacilityDepartment>(
    `/facilities/${facilityId}/departments/${departmentId}`,
    { method: 'PUT', body: payload }
  );
  return res.data;
}

export async function deleteFacilityDepartment(facilityId: number, departmentId: number): Promise<void> {
  await apiRequest<{ message: string }>(`/facilities/${facilityId}/departments/${departmentId}`, {
    method: 'DELETE',
  });
}

export async function fetchFacilityEquipment(
  facilityId: number,
  params: {
    page?: number;
    per_page?: number;
    search?: string;
    category?: EquipmentCategory | '';
    condition_status?: EquipmentCondition | '';
  } = {}
): Promise<ApiResponse<FacilityEquipment[]>> {
  const qs = toQueryString({
    page: params.page,
    per_page: params.per_page,
    search: params.search,
    category: params.category === '' ? undefined : params.category,
    condition_status: params.condition_status === '' ? undefined : params.condition_status,
  });
  return apiRequest<FacilityEquipment[]>(`/facilities/${facilityId}/equipment${qs}`);
}

export async function createFacilityEquipment(
  facilityId: number,
  payload: FacilityEquipmentPayload
): Promise<FacilityEquipment> {
  const res = await apiRequest<FacilityEquipment>(`/facilities/${facilityId}/equipment`, {
    method: 'POST',
    body: payload,
  });
  return res.data;
}

export async function updateFacilityEquipment(
  facilityId: number,
  equipmentId: number,
  payload: Partial<FacilityEquipmentPayload>
): Promise<FacilityEquipment> {
  const res = await apiRequest<FacilityEquipment>(`/facilities/${facilityId}/equipment/${equipmentId}`, {
    method: 'PUT',
    body: payload,
  });
  return res.data;
}

export async function deleteFacilityEquipment(facilityId: number, equipmentId: number): Promise<void> {
  await apiRequest<{ message: string }>(`/facilities/${facilityId}/equipment/${equipmentId}`, {
    method: 'DELETE',
  });
}

export async function fetchFacilityImages(facilityId: number): Promise<FacilityImage[]> {
  const res = await apiRequest<FacilityImage[]>(`/facilities/${facilityId}/images`);
  return res.data;
}

export async function uploadFacilityImage(
  facilityId: number,
  input: {
    file: File;
    visibility: ImageVisibility;
    image_type: ImageType;
    caption_ar?: string;
    caption_en?: string;
    is_primary?: boolean;
  }
): Promise<FacilityImage> {
  const form = new FormData();
  form.append('image', input.file);
  form.append('visibility', input.visibility);
  form.append('image_type', input.image_type);
  if (input.caption_ar) form.append('caption_ar', input.caption_ar);
  if (input.caption_en) form.append('caption_en', input.caption_en);
  form.append('is_primary', input.is_primary ? '1' : '0');

  const res = await apiRequest<FacilityImage>(`/facilities/${facilityId}/images`, {
    method: 'POST',
    body: form,
  });
  return res.data;
}

export async function updateFacilityImage(
  facilityId: number,
  imageId: number,
  payload: {
    visibility?: ImageVisibility;
    image_type?: ImageType;
    caption_ar?: string | null;
    caption_en?: string | null;
    is_primary?: boolean;
  }
): Promise<FacilityImage> {
  const res = await apiRequest<FacilityImage>(`/facilities/${facilityId}/images/${imageId}`, {
    method: 'PUT',
    body: payload,
  });
  return res.data;
}

export async function replaceFacilityImage(
  facilityId: number,
  imageId: number,
  file: File
): Promise<FacilityImage> {
  const form = new FormData();
  form.append('image', file);
  const res = await apiRequest<FacilityImage>(`/facilities/${facilityId}/images/${imageId}/replace`, {
    method: 'POST',
    body: form,
  });
  return res.data;
}

export async function deleteFacilityImage(facilityId: number, imageId: number): Promise<void> {
  await apiRequest<{ message: string }>(`/facilities/${facilityId}/images/${imageId}`, {
    method: 'DELETE',
  });
}

export async function fetchFacilityImageBlob(facilityId: number, imageId: number): Promise<Blob> {
  return fetchAuthorizedBlob(`/facilities/${facilityId}/images/${imageId}/file`);
}

export async function fetchFacilityNeeds(
  facilityId: number,
  params: {
    page?: number;
    per_page?: number;
    search?: string;
    category?: NeedCategory | '';
    priority?: NeedPriority | '';
    status?: NeedStatus | '';
  } = {}
): Promise<ApiResponse<FacilityNeed[]>> {
  const qs = toQueryString({
    page: params.page,
    per_page: params.per_page,
    search: params.search,
    category: params.category === '' ? undefined : params.category,
    priority: params.priority === '' ? undefined : params.priority,
    status: params.status === '' ? undefined : params.status,
  });
  return apiRequest<FacilityNeed[]>(`/facilities/${facilityId}/needs${qs}`);
}

export async function createFacilityNeed(
  facilityId: number,
  payload: FacilityNeedPayload
): Promise<FacilityNeed> {
  const res = await apiRequest<FacilityNeed>(`/facilities/${facilityId}/needs`, {
    method: 'POST',
    body: payload,
  });
  return res.data;
}

export async function updateFacilityNeed(
  facilityId: number,
  needId: number,
  payload: Partial<FacilityNeedPayload>
): Promise<FacilityNeed> {
  const res = await apiRequest<FacilityNeed>(`/facilities/${facilityId}/needs/${needId}`, {
    method: 'PUT',
    body: payload,
  });
  return res.data;
}

export async function deleteFacilityNeed(facilityId: number, needId: number): Promise<void> {
  await apiRequest<{ message: string }>(`/facilities/${facilityId}/needs/${needId}`, {
    method: 'DELETE',
  });
}
