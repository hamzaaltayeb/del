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

export interface PaginationMeta {
  current_page?: number;
  last_page?: number;
  per_page?: number;
  total?: number;
}

export interface ApiResponse<T> {
  success: boolean;
  data: T;
  meta?: PaginationMeta;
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

export type FacilityType =
  | 'TEACHING_HOSPITAL'
  | 'GENERAL_HOSPITAL'
  | 'SPECIALTY_HOSPITAL'
  | 'RURAL_HOSPITAL'
  | 'HEALTH_CENTER'
  | 'PRIMARY_CARE_UNIT';

export type OwnershipType = 'GOVERNMENT' | 'MILITARY_POLICE' | 'NGO' | 'PRIVATE';
export type OperationalStatus = 'ACTIVE' | 'PARTIAL' | 'SUSPENDED' | 'CLOSED';
export type PublicationStatus = 'DRAFT' | 'PUBLISHED' | 'ARCHIVED';
export type DepartmentOperationalStatus = 'OPERATIONAL' | 'LIMITED' | 'SUSPENDED';

export interface PublicFacilitySummary {
  id: number;
  code: string;
  name_ar: string;
  name_en: string;
  facility_type: FacilityType;
  ownership_type: OwnershipType;
  locality: LocalityReference | null;
  address_ar: string | null;
  address_en: string | null;
  public_phone: string | null;
  operational_status: OperationalStatus;
  is_emergency_24_7: boolean;
  total_beds: number;
  icu_beds: number;
  published_at: string | null;
  active_departments_count?: number;
}

export interface PublicFacilityDepartment {
  id: number;
  department_catalog_id: number;
  code: string | null;
  name_ar: string | null;
  name_en: string | null;
  operational_status: DepartmentOperationalStatus;
  service_hours: string | null;
}

export interface PublicFacilityImage {
  id: number;
  facility_id: number;
  image_type: ImageType;
  caption_ar: string | null;
  caption_en: string | null;
  is_primary: boolean;
  mime_type: string;
  width_px: number | null;
  height_px: number | null;
  file_url: string;
}

export interface PublicFacilityDetail extends PublicFacilitySummary {
  departments: PublicFacilityDepartment[];
  images: PublicFacilityImage[];
}

export interface HealthFacility {
  id: number;
  code: string;
  name_ar: string;
  name_en: string;
  facility_type: FacilityType;
  ownership_type: OwnershipType;
  locality_id: number;
  locality?: LocalityReference | null;
  address_ar: string | null;
  address_en: string | null;
  public_phone: string | null;
  internal_phone: string | null;
  internal_email: string | null;
  operational_status: OperationalStatus;
  is_emergency_24_7: boolean;
  total_beds: number;
  icu_beds: number;
  publication_status: PublicationStatus;
  published_at: string | null;
  archived_at: string | null;
  archive_reason: string | null;
  notes: string | null;
  facility_departments_count?: number;
  active_assignments_count?: number;
  equipment_count?: number;
  images_count?: number;
  open_needs_count?: number;
  created_at: string;
  updated_at: string;
}

export interface FacilityDepartment {
  id: number;
  facility_id: number;
  department_catalog_id: number;
  department_catalog?: DepartmentReference;
  is_active: boolean;
  operational_status: DepartmentOperationalStatus;
  bed_capacity: number;
  service_hours: string | null;
  is_public_visible: boolean;
  notes: string | null;
  created_at: string;
  updated_at: string;
}

export type CadreCategory =
  | 'PHYSICIAN'
  | 'SPECIALIST'
  | 'PHARMACIST'
  | 'NURSE'
  | 'MIDWIFE'
  | 'LAB_TECHNICIAN'
  | 'RADIOLOGY_TECHNICIAN'
  | 'ANESTHESIA_TECHNICIAN'
  | 'ADMIN_SUPPORT'
  | 'OTHER';

export type EmploymentType = 'PERMANENT' | 'CONTRACT' | 'SECONDED' | 'VOLUNTEER';
export type EmploymentStatus = 'ACTIVE' | 'ON_LEAVE' | 'SUSPENDED' | 'ARCHIVED';
export type AssignmentStatus = 'ACTIVE' | 'COMPLETED' | 'TRANSFERRED' | 'CANCELLED';

export interface StaffMember {
  id: number;
  employee_code: string;
  full_name_ar: string;
  full_name_en: string | null;
  cadre_category: CadreCategory;
  specialization_ar: string | null;
  specialization_en: string | null;
  license_number: string | null;
  employment_type: EmploymentType;
  employment_status: EmploymentStatus;
  primary_facility_id: number | null;
  primary_facility?: { id: number; code: string; name_ar: string; name_en: string } | null;
  private_phone: string | null;
  private_email: string | null;
  national_id_masked: string | null;
  notes: string | null;
  active_assignments_count?: number;
  assignments?: StaffAssignment[];
  created_at: string;
  updated_at: string;
}

export interface StaffAssignment {
  id: number;
  staff_member_id: number;
  facility_id: number;
  facility_department_id: number | null;
  assignment_role_ar: string;
  assignment_role_en: string | null;
  start_date: string;
  end_date: string | null;
  is_current: boolean;
  status: AssignmentStatus;
  notes: string | null;
  staff_member?: {
    id: number;
    employee_code: string;
    full_name_ar: string;
    full_name_en: string | null;
    cadre_category: CadreCategory;
    employment_status: EmploymentStatus;
  };
  facility?: {
    id: number;
    code: string;
    name_ar: string;
    name_en: string;
  };
  facility_department?: FacilityDepartment | null;
  created_at: string;
  updated_at: string;
}

export type EquipmentCategory =
  | 'DIAGNOSTIC'
  | 'SURGICAL'
  | 'LIFE_SUPPORT'
  | 'LABORATORY'
  | 'RADIOLOGY'
  | 'COLD_CHAIN'
  | 'POWER_WATER'
  | 'IT_COMMUNICATION'
  | 'OTHER';

export type EquipmentCondition = 'NEW' | 'GOOD' | 'FAIR' | 'NEEDS_REPAIR' | 'OUT_OF_SERVICE';

export interface FacilityEquipment {
  id: number;
  facility_id: number;
  facility_department_id: number | null;
  facility_department?: FacilityDepartment | null;
  asset_code: string | null;
  name_ar: string;
  name_en: string | null;
  category: EquipmentCategory;
  quantity_total: number;
  quantity_functional: number;
  condition_status: EquipmentCondition;
  manufacturer: string | null;
  model_number: string | null;
  serial_number: string | null;
  last_inspected_at: string | null;
  notes: string | null;
  created_at: string;
  updated_at: string;
}

export type ImageVisibility = 'PUBLIC' | 'PRIVATE';
export type ImageType =
  | 'EXTERIOR'
  | 'DEPARTMENT'
  | 'EQUIPMENT'
  | 'DAMAGE_ASSESSMENT'
  | 'DOCUMENTATION'
  | 'OTHER';

export interface FacilityImage {
  id: number;
  facility_id: number;
  visibility: ImageVisibility;
  image_type: ImageType;
  caption_ar: string | null;
  caption_en: string | null;
  is_primary: boolean;
  original_filename: string;
  mime_type: string;
  file_size_bytes: number;
  width_px: number | null;
  height_px: number | null;
  sha256_checksum: string;
  file_endpoint: string;
  created_at: string;
}

export type NeedCategory =
  | 'EQUIPMENT'
  | 'STAFFING'
  | 'INFRASTRUCTURE'
  | 'POWER_WATER'
  | 'MEDICAL_SUPPLIES'
  | 'TRANSPORT'
  | 'OTHER';

export type NeedPriority = 'LOW' | 'MEDIUM' | 'HIGH' | 'CRITICAL';
export type NeedStatus =
  | 'OPEN'
  | 'UNDER_REVIEW'
  | 'APPROVED'
  | 'FULFILLED'
  | 'DEFERRED'
  | 'CANCELLED';

export interface FacilityNeed {
  id: number;
  facility_id: number;
  facility_department_id: number | null;
  facility_department?: FacilityDepartment | null;
  category: NeedCategory;
  title_ar: string;
  title_en: string | null;
  description: string;
  priority: NeedPriority;
  requested_quantity: number;
  unit_label: string | null;
  status: NeedStatus;
  reported_date: string;
  target_date: string | null;
  resolved_at: string | null;
  internal_notes: string | null;
  created_at: string;
  updated_at: string;
}
