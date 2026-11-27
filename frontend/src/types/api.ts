export type UserRole = 'SYSTEM_ADMIN' | 'MINISTRY_USER';

export interface UserAccount {
  id: number;
  full_name: string;
  email: string;
  role: UserRole;
  is_active: boolean;
  last_login_at: string | null;
  created_at: string;
}

export interface AuthTokenResponse {
  access_token: string;
  token_type: 'Bearer';
  expires_in: number;
  csrf_token: string;
  user: UserAccount;
}

export interface ApiErrorDetail {
  code: string;
  message: string;
  details?: Record<string, string[]>;
}

export interface ApiResponse<T> {
  success: boolean;
  data: T;
  meta?: {
    current_page?: number;
    last_page?: number;
    per_page?: number;
    total?: number;
  };
  error?: ApiErrorDetail;
}

export interface LocalityReference {
  id: number;
  code: string;
  name_ar: string;
  name_en: string;
  is_provisional: boolean;
}

export interface DepartmentReference {
  id: number;
  code: string;
  name_ar: string;
  name_en: string;
  sort_order: number;
}

export interface IndicatorReference {
  id: number;
  code: string;
  name_ar: string;
  name_en: string;
  aggregation_role: 'PRIMARY_TOTAL' | 'SUBSET_BREAKDOWN';
  reporting_level: 'FACILITY_ONLY' | 'DEPARTMENT_ONLY' | 'BOTH_PERMITTED';
  unit: string;
}

export interface DiagnosticTestReference {
  id: number;
  code: string;
  name_ar: string;
  name_en: string;
  category: string;
}

export interface MedicineReference {
  id: number;
  code: string;
  generic_name_ar: string;
  generic_name_en: string;
  dosage_form: string;
  strength: string;
}

export interface HealthStatus {
  status: string;
  service: string;
  version: string;
  database: string;
  timestamp: string;
}
