import {
  ApiResponse,
  AssignmentStatus,
  CadreCategory,
  EmploymentStatus,
  EmploymentType,
  StaffAssignment,
  StaffMember,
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

export interface StaffMemberPayload {
  employee_code: string;
  full_name_ar: string;
  full_name_en?: string | null;
  cadre_category: CadreCategory;
  specialization_ar?: string | null;
  specialization_en?: string | null;
  license_number?: string | null;
  employment_type: EmploymentType;
  employment_status: EmploymentStatus;
  primary_facility_id?: number | null;
  private_phone?: string | null;
  private_email?: string | null;
  national_id_masked?: string | null;
  notes?: string | null;
}

export interface StaffAssignmentPayload {
  staff_member_id: number;
  facility_id: number;
  facility_department_id?: number | null;
  assignment_role_ar: string;
  assignment_role_en?: string | null;
  start_date: string;
  end_date?: string | null;
  notes?: string | null;
}

export async function fetchStaffList(params: {
  page?: number;
  per_page?: number;
  search?: string;
  cadre_category?: CadreCategory | '';
  employment_status?: EmploymentStatus | '';
  facility_id?: number | '';
} = {}): Promise<ApiResponse<StaffMember[]>> {
  const qs = toQueryString({
    page: params.page,
    per_page: params.per_page,
    search: params.search,
    cadre_category: params.cadre_category === '' ? undefined : params.cadre_category,
    employment_status: params.employment_status === '' ? undefined : params.employment_status,
    facility_id: params.facility_id === '' ? undefined : params.facility_id,
  });
  return apiRequest<StaffMember[]>(`/staff${qs}`);
}

export async function fetchStaffMember(id: number): Promise<StaffMember> {
  const res = await apiRequest<StaffMember>(`/staff/${id}`);
  return res.data;
}

export async function createStaffMember(payload: StaffMemberPayload): Promise<StaffMember> {
  const res = await apiRequest<StaffMember>('/staff', { method: 'POST', body: payload });
  return res.data;
}

export async function updateStaffMember(
  id: number,
  payload: Partial<StaffMemberPayload>
): Promise<StaffMember> {
  const res = await apiRequest<StaffMember>(`/staff/${id}`, { method: 'PUT', body: payload });
  return res.data;
}

export async function deleteStaffMember(id: number): Promise<void> {
  await apiRequest<{ message: string }>(`/staff/${id}`, { method: 'DELETE' });
}

export async function fetchStaffAssignments(params: {
  page?: number;
  per_page?: number;
  facility_id?: number | '';
  staff_member_id?: number | '';
  is_current?: boolean | '';
  status?: AssignmentStatus | '';
} = {}): Promise<ApiResponse<StaffAssignment[]>> {
  const qs = toQueryString({
    page: params.page,
    per_page: params.per_page,
    facility_id: params.facility_id === '' ? undefined : params.facility_id,
    staff_member_id: params.staff_member_id === '' ? undefined : params.staff_member_id,
    is_current: params.is_current === '' ? undefined : params.is_current,
    status: params.status === '' ? undefined : params.status,
  });
  return apiRequest<StaffAssignment[]>(`/staff-assignments${qs}`);
}

export async function createStaffAssignment(payload: StaffAssignmentPayload): Promise<StaffAssignment> {
  const res = await apiRequest<StaffAssignment>('/staff-assignments', {
    method: 'POST',
    body: payload,
  });
  return res.data;
}

export async function endStaffAssignment(
  id: number,
  payload: { end_date: string; status: 'COMPLETED' | 'TRANSFERRED' | 'CANCELLED'; notes?: string }
): Promise<StaffAssignment> {
  const res = await apiRequest<StaffAssignment>(`/staff-assignments/${id}/end`, {
    method: 'POST',
    body: payload,
  });
  return res.data;
}
