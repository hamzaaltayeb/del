import React, { useEffect } from 'react';
import { render, screen, waitFor, within } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { MemoryRouter } from 'react-router-dom';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { ErrorBoundary } from '../components/ErrorBoundary';
import { ProtectedImage } from '../components/ProtectedImage';
import { AuthProvider } from '../contexts/AuthContext';
import { I18nProvider, useI18n } from '../contexts/I18nContext';
import { EquipmentSection } from '../features/admin/facilities/EquipmentSection';
import { NeedsSection } from '../features/admin/facilities/NeedsSection';
import { AppRoutes } from '../routes/AppRoutes';
import { clearInMemoryAuthTokens } from '../services/apiClient';
import {
  FacilityDepartment,
  FacilityEquipment,
  FacilityNeed,
  HealthFacility,
  StaffMember,
  UserRole,
} from '../types/api';

function jsonResponse(body: unknown, status = 200): Response {
  return new Response(JSON.stringify(body), {
    status,
    headers: { 'Content-Type': 'application/json' },
  });
}

function renderAppRoute(initialRoute: string) {
  return render(
    <ErrorBoundary>
      <I18nProvider>
        <AuthProvider>
          <MemoryRouter initialEntries={[initialRoute]}>
            <AppRoutes />
          </MemoryRouter>
        </AuthProvider>
      </I18nProvider>
    </ErrorBoundary>
  );
}

const EnglishActivator: React.FC<{ children: React.ReactNode }> = ({ children }) => {
  const { setLanguage } = useI18n();
  useEffect(() => {
    setLanguage('en');
  }, [setLanguage]);
  return <>{children}</>;
};

function renderWithProviders(ui: React.ReactElement, language: 'ar' | 'en' = 'ar') {
  return render(
    <ErrorBoundary>
      <I18nProvider>
        <AuthProvider>
          <MemoryRouter>
            {language === 'en' ? <EnglishActivator>{ui}</EnglishActivator> : ui}
          </MemoryRouter>
        </AuthProvider>
      </I18nProvider>
    </ErrorBoundary>
  );
}

const mockLocalities = [
  { id: 1, code: 'KOSTI', name_ar: 'كوستي', name_en: 'Kosti', is_provisional: true },
  { id: 2, code: 'RABAK', name_ar: 'ربك', name_en: 'Rabak', is_provisional: true },
];

const mockCatalogDepartments = [
  { id: 1, code: 'EMERGENCY_TRAUMA', name_ar: 'الطوارئ والإصابات', name_en: 'Emergency & Trauma', sort_order: 1 },
  { id: 7, code: 'ENT', name_ar: 'الأنف والأذن والحنجرة', name_en: 'ENT', sort_order: 7 },
  { id: 8, code: 'DERMATOLOGY', name_ar: 'الأمراض الجلدية', name_en: 'Dermatology', sort_order: 8 },
];

function makeUser(role: UserRole) {
  return {
    id: role === 'SYSTEM_ADMIN' ? 1 : 2,
    full_name: role === 'SYSTEM_ADMIN' ? 'مدير النظام' : 'مستخدم الوزارة',
    email: role === 'SYSTEM_ADMIN' ? 'admin@health.gov.sd' : 'ministry@health.gov.sd',
    role,
    is_active: true,
    last_login_at: null,
    created_at: '2026-11-27T08:00:00Z',
  };
}

function makeRefreshResponse(role: UserRole): Response {
  return jsonResponse({
    success: true,
    data: {
      access_token: 'mock.jwt.token',
      token_type: 'Bearer',
      expires_in: 900,
      csrf_token: 'mock-csrf-token',
      user: makeUser(role),
    },
  });
}

function makeFacility(overrides: Partial<HealthFacility> = {}): HealthFacility {
  return {
    id: 10,
    code: 'KOSTI-TH-01',
    name_ar: 'مستشفى كوستي التعليمي',
    name_en: 'Kosti Teaching Hospital',
    facility_type: 'TEACHING_HOSPITAL',
    ownership_type: 'GOVERNMENT',
    locality_id: 1,
    locality: mockLocalities[0],
    address_ar: 'حي النصر - كوستي',
    address_en: 'Al-Nasr District, Kosti',
    public_phone: '+249120000001',
    internal_phone: '+249129999999',
    internal_email: 'director.kosti@health.gov.sd',
    operational_status: 'ACTIVE',
    is_emergency_24_7: true,
    total_beds: 120,
    icu_beds: 12,
    publication_status: 'DRAFT',
    published_at: null,
    archived_at: null,
    archive_reason: null,
    notes: 'ملاحظات داخلية',
    created_at: '2026-11-27T08:00:00Z',
    updated_at: '2026-11-27T08:00:00Z',
    ...overrides,
  };
}

const sampleDepartments: FacilityDepartment[] = [
  {
    id: 101,
    facility_id: 10,
    department_catalog_id: 7,
    department_catalog: mockCatalogDepartments[1],
    is_active: true,
    operational_status: 'OPERATIONAL',
    bed_capacity: 12,
    service_hours: '08:00-15:00',
    is_public_visible: true,
    notes: null,
    created_at: '2026-11-27T08:00:00Z',
    updated_at: '2026-11-27T08:00:00Z',
  },
];

describe('Nile Health Phase 2 Frontend Modules', () => {
  beforeEach(() => {
    clearInMemoryAuthTokens();
    localStorage.clear();
    sessionStorage.clear();
    vi.restoreAllMocks();
  });

  afterEach(() => {
    vi.unstubAllGlobals();
  });

  it('renders public facilities directory with search and locality/type filtering', async () => {
    const publicFacilities = [
      {
        id: 10,
        code: 'KOSTI-TH-01',
        name_ar: 'مستشفى كوستي التعليمي',
        name_en: 'Kosti Teaching Hospital',
        facility_type: 'TEACHING_HOSPITAL',
        ownership_type: 'GOVERNMENT',
        locality: mockLocalities[0],
        address_ar: null,
        address_en: null,
        public_phone: '+249120000001',
        operational_status: 'ACTIVE',
        is_emergency_24_7: true,
        total_beds: 120,
        icu_beds: 12,
        published_at: '2026-11-27T09:00:00Z',
      },
      {
        id: 11,
        code: 'RABAK-HC-01',
        name_ar: 'مركز ربك الصحي',
        name_en: 'Rabak Health Center',
        facility_type: 'HEALTH_CENTER',
        ownership_type: 'GOVERNMENT',
        locality: mockLocalities[1],
        address_ar: null,
        address_en: null,
        public_phone: '+249120000002',
        operational_status: 'PARTIAL',
        is_emergency_24_7: false,
        total_beds: 20,
        icu_beds: 0,
        published_at: '2026-11-27T09:00:00Z',
      },
    ];

    const fetchMock = vi.spyOn(globalThis, 'fetch').mockImplementation(async (input) => {
      const url = typeof input === 'string' ? input : input.toString();
      if (url.endsWith('/auth/refresh')) {
        return jsonResponse({ success: false, data: null }, 401);
      }
      if (url.endsWith('/reference/localities')) {
        return jsonResponse({ success: true, data: mockLocalities });
      }
      if (url.endsWith('/reference/departments')) {
        return jsonResponse({ success: true, data: mockCatalogDepartments });
      }
      if (url.includes('/public/facilities')) {
        const parsed = new URL(url, 'http://localhost');
        const localityParam = parsed.searchParams.get('locality_id');
        const typeParam = parsed.searchParams.get('facility_type');
        const searchParam = parsed.searchParams.get('search')?.toLowerCase() ?? '';
        const filtered = publicFacilities.filter((f) => {
          if (localityParam && String(f.locality?.id) !== localityParam) return false;
          if (typeParam && f.facility_type !== typeParam) return false;
          if (searchParam && !f.name_ar.includes(searchParam) && !f.code.toLowerCase().includes(searchParam)) {
            return false;
          }
          return true;
        });
        return jsonResponse({
          success: true,
          data: filtered,
          meta: { current_page: 1, last_page: 1, per_page: 12, total: filtered.length },
        });
      }
      return jsonResponse({ success: true, data: [] });
    });

    renderAppRoute('/facilities');

    await waitFor(() => {
      expect(screen.getByText('مستشفى كوستي التعليمي')).toBeInTheDocument();
      expect(screen.getByText('مركز ربك الصحي')).toBeInTheDocument();
    });

    const user = userEvent.setup();
    await user.selectOptions(screen.getByLabelText('المحلية'), '2');

    await waitFor(() => {
      expect(screen.queryByText('مستشفى كوستي التعليمي')).not.toBeInTheDocument();
      expect(screen.getByText('مركز ربك الصحي')).toBeInTheDocument();
    });

    await user.selectOptions(screen.getByLabelText('المحلية'), '');
    await user.selectOptions(screen.getByLabelText('نوع المنشأة'), 'TEACHING_HOSPITAL');

    await waitFor(() => {
      expect(screen.getByText('مستشفى كوستي التعليمي')).toBeInTheDocument();
      expect(screen.queryByText('مركز ربك الصحي')).not.toBeInTheDocument();
    });

    await user.type(screen.getByLabelText('بحث'), 'KOSTI');

    await waitFor(() => {
      expect(
        fetchMock.mock.calls.some(([req]) => String(req).includes('search=KOSTI'))
      ).toBe(true);
    });
  });

  it('enforces role-sensitive delete control and publish workflow on FacilitiesManagementPage', async () => {
    let facilitiesState: HealthFacility[] = [makeFacility({ publication_status: 'DRAFT' })];

    // 1. Render as MINISTRY_USER: Publish visible, Delete hidden
    const ministryFetch = vi.spyOn(globalThis, 'fetch').mockImplementation(async (input, init) => {
      const url = typeof input === 'string' ? input : input.toString();
      const method = init?.method ?? 'GET';
      if (url.endsWith('/auth/refresh')) return makeRefreshResponse('MINISTRY_USER');
      if (url.endsWith('/reference/localities')) return jsonResponse({ success: true, data: mockLocalities });
      if (url.includes('/facilities/10/publish') && method === 'POST') {
        facilitiesState = [makeFacility({ publication_status: 'PUBLISHED' })];
        return jsonResponse({ success: true, data: facilitiesState[0] });
      }
      if (url.includes('/facilities')) {
        return jsonResponse({
          success: true,
          data: facilitiesState,
          meta: { current_page: 1, last_page: 1, per_page: 15, total: 1 },
        });
      }
      return jsonResponse({ success: true, data: [] });
    });

    const { unmount } = renderAppRoute('/dashboard/facilities');

    await waitFor(() => {
      expect(screen.getByText('مستشفى كوستي التعليمي')).toBeInTheDocument();
    });

    expect(screen.getByRole('button', { name: 'نشر للجمهور' })).toBeInTheDocument();
    expect(screen.queryByRole('button', { name: 'حذف' })).not.toBeInTheDocument();

    const user = userEvent.setup();
    await user.click(screen.getByRole('button', { name: 'نشر للجمهور' }));

    await waitFor(() => {
      expect(ministryFetch.mock.calls.some(([u]) => String(u).includes('/facilities/10/publish'))).toBe(true);
      const table = screen.getByRole('table');
      expect(within(table).getByText('منشور')).toBeInTheDocument();
    });
    unmount();

    // 2. Render as SYSTEM_ADMIN: Delete visible
    clearInMemoryAuthTokens();
    vi.restoreAllMocks();
    vi.spyOn(globalThis, 'fetch').mockImplementation(async (input) => {
      const url = typeof input === 'string' ? input : input.toString();
      if (url.endsWith('/auth/refresh')) return makeRefreshResponse('SYSTEM_ADMIN');
      if (url.endsWith('/reference/localities')) return jsonResponse({ success: true, data: mockLocalities });
      if (url.includes('/facilities')) {
        return jsonResponse({
          success: true,
          data: facilitiesState,
          meta: { current_page: 1, last_page: 1, per_page: 15, total: 1 },
        });
      }
      return jsonResponse({ success: true, data: [] });
    });

    renderAppRoute('/dashboard/facilities');
    await waitFor(() => {
      expect(screen.getByRole('button', { name: 'حذف' })).toBeInTheDocument();
    });
  });

  it('validates FacilityFormPage required fields & ICU beds constraint before submitting valid facility', async () => {
    let createdPayload: Record<string, unknown> | null = null;
    const savedFacility = makeFacility({ id: 25, code: 'AD-DUEIM-01', name_ar: 'مستشفى الدويم', name_en: 'Ad Dueim Hospital' });

    const fetchMock = vi.spyOn(globalThis, 'fetch').mockImplementation(async (input, init) => {
      const url = typeof input === 'string' ? input : input.toString();
      const method = init?.method ?? 'GET';
      if (url.endsWith('/auth/refresh')) return makeRefreshResponse('MINISTRY_USER');
      if (url.endsWith('/reference/localities')) return jsonResponse({ success: true, data: mockLocalities });
      if (url.endsWith('/reference/departments')) return jsonResponse({ success: true, data: mockCatalogDepartments });
      if (url.endsWith('/facilities') && method === 'POST') {
        createdPayload = JSON.parse(String(init?.body ?? '{}')) as Record<string, unknown>;
        return jsonResponse({ success: true, data: savedFacility }, 201);
      }
      if (url.endsWith('/facilities/25/departments')) {
        return jsonResponse({ success: true, data: [] });
      }
      if (url.endsWith('/facilities/25')) {
        return jsonResponse({ success: true, data: savedFacility });
      }
      return jsonResponse({ success: true, data: [] });
    });

    renderAppRoute('/dashboard/facilities/new');

    await waitFor(() => {
      expect(screen.getByRole('heading', { name: 'إضافة منشأة جديدة' })).toBeInTheDocument();
    });

    const user = userEvent.setup();

    // Empty submit blocked by frontend validation
    await user.click(screen.getByRole('button', { name: 'حفظ' }));
    expect(screen.getByRole('alert')).toHaveTextContent(
      'يرجى تعبئة الرمز والاسم بالعربية والاسم بالإنجليزية والمحلية.'
    );
    expect(
      fetchMock.mock.calls.some(([u, i]) => String(u).endsWith('/facilities') && (i?.method ?? 'GET') === 'POST')
    ).toBe(false);

    // Fill required fields with icu_beds > total_beds
    await user.type(screen.getByLabelText(/الرمز التعريفي/), 'AD-DUEIM-01');
    await user.type(screen.getByLabelText(/الاسم بالعربية/), 'مستشفى الدويم');
    await user.type(screen.getByLabelText(/الاسم بالإنجليزية/), 'Ad Dueim Hospital');
    await user.clear(screen.getByLabelText('إجمالي الأسرّة'));
    await user.type(screen.getByLabelText('إجمالي الأسرّة'), '10');
    await user.clear(screen.getByLabelText('أسرّة العناية المكثفة'));
    await user.type(screen.getByLabelText('أسرّة العناية المكثفة'), '15');
    await user.click(screen.getByRole('button', { name: 'حفظ' }));

    expect(screen.getByRole('alert')).toHaveTextContent(
      'أسرّة العناية المكثفة لا يمكن أن تتجاوز إجمالي الأسرّة.'
    );

    // Fix ICU beds and submit
    await user.clear(screen.getByLabelText('أسرّة العناية المكثفة'));
    await user.type(screen.getByLabelText('أسرّة العناية المكثفة'), '5');
    await user.click(screen.getByRole('button', { name: 'حفظ' }));

    await waitFor(() => {
      expect(createdPayload).not.toBeNull();
      expect(createdPayload?.code).toBe('AD-DUEIM-01');
      expect(createdPayload?.icu_beds).toBe(5);
      expect(screen.getByRole('heading', { name: 'مستشفى الدويم' })).toBeInTheDocument();
    });
  });

  it('hides department and image delete controls from MINISTRY_USER and allows SYSTEM_ADMIN deletion', async () => {
    const confirmSpy = vi.spyOn(window, 'confirm').mockReturnValue(true);
    const revokeSpy = vi.fn();
    Object.defineProperty(globalThis.URL, 'createObjectURL', {
      writable: true,
      configurable: true,
      value: vi.fn(() => 'blob:mock-facility-image'),
    });
    Object.defineProperty(globalThis.URL, 'revokeObjectURL', {
      writable: true,
      configurable: true,
      value: revokeSpy,
    });

    let deptsState: FacilityDepartment[] = [...sampleDepartments];
    const sampleImage = {
      id: 77,
      facility_id: 10,
      visibility: 'PRIVATE',
      image_type: 'EXTERIOR',
      caption_ar: 'صورة الواجهة',
      caption_en: 'Exterior',
      is_primary: true,
      original_filename: 'front.png',
      mime_type: 'image/png',
      file_size_bytes: 512,
      width_px: 100,
      height_px: 100,
      file_endpoint: '/facilities/10/images/77/file',
      created_at: '2026-11-27T08:00:00Z',
    };

    const mockRoleRequests = (role: UserRole) =>
      vi.spyOn(globalThis, 'fetch').mockImplementation(async (input, init) => {
        const url = typeof input === 'string' ? input : input.toString();
        const method = init?.method ?? 'GET';
        if (url.endsWith('/auth/refresh')) return makeRefreshResponse(role);
        if (url.endsWith('/reference/departments')) return jsonResponse({ success: true, data: mockCatalogDepartments });
        if (url.endsWith('/facilities/10')) return jsonResponse({ success: true, data: makeFacility() });
        if (url.endsWith('/facilities/10/departments') && method === 'GET') {
          return jsonResponse({ success: true, data: deptsState });
        }
        if (url.endsWith('/facilities/10/departments/101') && method === 'DELETE') {
          deptsState = [];
          return jsonResponse({ success: true, data: { message: 'Deleted' } });
        }
        if (url.endsWith('/facilities/10/images') && method === 'GET') {
          return jsonResponse({ success: true, data: [sampleImage] });
        }
        if (url.endsWith('/facilities/10/images/77/file')) {
          return new Response(new Blob(['png-bytes'], { type: 'image/png' }), { status: 200 });
        }
        return jsonResponse({ success: true, data: [] });
      });

    // 1. MINISTRY_USER view: can access tabs, Add Department button present, NO Delete buttons on depts or images
    mockRoleRequests('MINISTRY_USER');
    const { unmount } = renderAppRoute('/dashboard/facilities/10');
    const user = userEvent.setup();

    await waitFor(() => {
      expect(screen.getByRole('tab', { name: 'الأقسام' })).toBeInTheDocument();
    });

    await user.click(screen.getByRole('tab', { name: 'الأقسام' }));
    await waitFor(() => {
      expect(screen.getByText('الأنف والأذن والحنجرة')).toBeInTheDocument();
    });
    expect(screen.getByRole('button', { name: 'تفعيل قسم بالمنشأة' })).toBeInTheDocument();
    expect(screen.queryByRole('button', { name: 'حذف' })).not.toBeInTheDocument();

    await user.click(screen.getByRole('tab', { name: 'الصور' }));
    await waitFor(() => {
      expect(screen.getByRole('img', { name: 'صورة الواجهة' })).toHaveAttribute('src', 'blob:mock-facility-image');
    });
    expect(screen.queryByRole('button', { name: 'حذف' })).not.toBeInTheDocument();
    unmount();

    // 2. SYSTEM_ADMIN view: Delete buttons rendered on both Departments & Images tabs
    clearInMemoryAuthTokens();
    vi.restoreAllMocks();
    vi.spyOn(window, 'confirm').mockReturnValue(true);
    mockRoleRequests('SYSTEM_ADMIN');

    renderAppRoute('/dashboard/facilities/10');
    await waitFor(() => {
      expect(screen.getByRole('tab', { name: 'الأقسام' })).toBeInTheDocument();
    });
    await user.click(screen.getByRole('tab', { name: 'الأقسام' }));
    const deleteDeptBtn = await screen.findByRole('button', { name: 'حذف' });
    await user.click(deleteDeptBtn);

    await waitFor(() => {
      expect(screen.getByText('لا توجد أقسام مسجلة حالياً.')).toBeInTheDocument();
    });

    await user.click(screen.getByRole('tab', { name: 'الصور' }));
    await waitFor(() => {
      expect(screen.getByRole('button', { name: 'حذف' })).toBeInTheDocument();
    });
    expect(confirmSpy).toBeDefined();
  });

  it('renders ProtectedImage loading, authenticated blob img, and error fallback state', async () => {
    Object.defineProperty(globalThis.URL, 'createObjectURL', {
      writable: true,
      configurable: true,
      value: vi.fn(() => 'blob:protected-preview'),
    });
    const revokeSpy = vi.fn();
    Object.defineProperty(globalThis.URL, 'revokeObjectURL', {
      writable: true,
      configurable: true,
      value: revokeSpy,
    });

    vi.spyOn(globalThis, 'fetch').mockImplementation(async (input) => {
      const url = typeof input === 'string' ? input : input.toString();
      if (url.endsWith('/auth/refresh')) return makeRefreshResponse('MINISTRY_USER');
      if (url.endsWith('/facilities/10/images/1/file')) {
        return new Response(new Blob(['img'], { type: 'image/png' }), { status: 200 });
      }
      if (url.endsWith('/facilities/10/images/999/file')) {
        return jsonResponse({ success: false, data: null }, 403);
      }
      return jsonResponse({ success: true, data: [] });
    });

    const { unmount } = renderWithProviders(
      <ProtectedImage
        facilityId={10}
        imageId={1}
        alt="صورة المنشأة"
        loadingLabel="جاري التحميل..."
        errorLabel="تعذر تحميل الصورة"
      />
    );

    expect(screen.getByText('جاري التحميل...')).toBeInTheDocument();
    await waitFor(() => {
      const img = screen.getByRole('img', { name: 'صورة المنشأة' });
      expect(img).toHaveAttribute('src', 'blob:protected-preview');
    });

    unmount();
    expect(revokeSpy).toHaveBeenCalledWith('blob:protected-preview');

    renderWithProviders(
      <ProtectedImage
        facilityId={10}
        imageId={999}
        alt="صورة مرفوضة"
        loadingLabel="جاري التحميل..."
        errorLabel="تعذر تحميل الصورة"
      />
    );

    await waitFor(() => {
      expect(screen.getByText('تعذر تحميل الصورة')).toBeInTheDocument();
    });
  });

  it('supports equipment create, frontend validation, and full edit workflow with error & success feedback', async () => {
    let equipmentItems: FacilityEquipment[] = [
      {
        id: 50,
        facility_id: 10,
        facility_department_id: 101,
        asset_code: 'EQ-001',
        name_ar: 'جهاز أشعة سينية',
        name_en: 'X-Ray Machine',
        category: 'RADIOLOGY',
        quantity_total: 4,
        quantity_functional: 2,
        condition_status: 'FAIR',
        manufacturer: 'Siemens',
        model_number: null,
        serial_number: null,
        last_inspected_at: '2026-11-01',
        notes: null,
        created_at: '2026-11-27T08:00:00Z',
        updated_at: '2026-11-27T08:00:00Z',
      },
    ];

    vi.spyOn(globalThis, 'fetch').mockImplementation(async (input, init) => {
      const url = typeof input === 'string' ? input : input.toString();
      const method = init?.method ?? 'GET';
      if (url.endsWith('/auth/refresh')) return makeRefreshResponse('MINISTRY_USER');
      if (url.includes('/facilities/10/equipment/50') && method === 'PUT') {
        const body = JSON.parse(String(init?.body ?? '{}')) as Partial<FacilityEquipment>;
        equipmentItems = [
          {
            ...equipmentItems[0],
            ...body,
          },
        ];
        return jsonResponse({ success: true, data: equipmentItems[0] });
      }
      if (url.includes('/facilities/10/equipment') && method === 'POST') {
        const body = JSON.parse(String(init?.body ?? '{}')) as Partial<FacilityEquipment>;
        const created: FacilityEquipment = {
          ...equipmentItems[0],
          id: 51,
          asset_code: body.asset_code ?? 'EQ-002',
          name_ar: body.name_ar ?? 'جهاز تنفس',
          quantity_total: body.quantity_total ?? 1,
          quantity_functional: body.quantity_functional ?? 1,
          condition_status: body.condition_status ?? 'NEW',
        };
        equipmentItems = [...equipmentItems, created];
        return jsonResponse({ success: true, data: created }, 201);
      }
      if (url.includes('/facilities/10/equipment')) {
        return jsonResponse({
          success: true,
          data: equipmentItems,
          meta: { current_page: 1, last_page: 1, per_page: 10, total: equipmentItems.length },
        });
      }
      return jsonResponse({ success: true, data: [] });
    });

    renderWithProviders(<EquipmentSection facilityId={10} departments={sampleDepartments} />);

    await waitFor(() => {
      expect(screen.getByText('جهاز أشعة سينية')).toBeInTheDocument();
    });

    // MINISTRY_USER sees Edit but not Delete
    expect(screen.getByRole('button', { name: 'تعديل' })).toBeInTheDocument();
    expect(screen.queryByRole('button', { name: 'حذف' })).not.toBeInTheDocument();

    const user = userEvent.setup();
    await user.click(screen.getByRole('button', { name: 'تعديل' }));

    expect(screen.getByRole('heading', { name: 'تعديل بيانات الجهاز' })).toBeInTheDocument();
    expect(screen.getByLabelText(/اسم الجهاز بالعربية/)).toHaveValue('جهاز أشعة سينية');
    expect(screen.getByLabelText('الكمية الإجمالية')).toHaveValue(4);
    expect(screen.getByLabelText('الكمية الصالحة للعمل')).toHaveValue(2);

    // Invalid quantity_functional > quantity_total rejected on client
    await user.clear(screen.getByLabelText('الكمية الصالحة للعمل'));
    await user.type(screen.getByLabelText('الكمية الصالحة للعمل'), '9');
    await user.click(screen.getByRole('button', { name: 'حفظ' }));
    expect(screen.getByText('الكمية الصالحة للعمل لا يمكن أن تتجاوز الكمية الإجمالية.')).toBeInTheDocument();

    // Valid edit succeeds and refreshes table
    await user.clear(screen.getByLabelText('الكمية الصالحة للعمل'));
    await user.type(screen.getByLabelText('الكمية الصالحة للعمل'), '4');
    await user.selectOptions(screen.getByLabelText('الحالة الفنية'), 'GOOD');
    await user.click(screen.getByRole('button', { name: 'حفظ' }));

    await waitFor(() => {
      expect(screen.getByText('تم حفظ التغييرات بنجاح.')).toBeInTheDocument();
      const row = screen.getByText('جهاز أشعة سينية').closest('tr');
      expect(row).not.toBeNull();
      expect(within(row!).getByText('جيد')).toBeInTheDocument();
    });

    // Create new equipment works as well
    await user.click(screen.getByRole('button', { name: 'إضافة جهاز / معدة' }));
    await user.type(screen.getByLabelText(/اسم الجهاز بالعربية/), 'جهاز تنفس صناعي');
    await user.click(screen.getByRole('button', { name: 'حفظ' }));

    await waitFor(() => {
      expect(screen.getByText('جهاز تنفس صناعي')).toBeInTheDocument();
    });
  });

  it('supports facility needs edit workflow in English LTR and updates status to FULFILLED', async () => {
    let needItems: FacilityNeed[] = [
      {
        id: 80,
        facility_id: 10,
        facility_department_id: 101,
        category: 'POWER_WATER',
        title_ar: 'مولد كهربائي احتياطي',
        title_en: 'Backup Power Generator',
        description: 'Required for 24/7 emergency feed',
        priority: 'CRITICAL',
        requested_quantity: 1,
        unit_label: 'Unit',
        status: 'OPEN',
        reported_date: '2026-11-20',
        target_date: '2026-12-10',
        resolved_at: null,
        internal_notes: null,
        created_at: '2026-11-27T08:00:00Z',
        updated_at: '2026-11-27T08:00:00Z',
      },
    ];

    vi.spyOn(globalThis, 'fetch').mockImplementation(async (input, init) => {
      const url = typeof input === 'string' ? input : input.toString();
      const method = init?.method ?? 'GET';
      if (url.endsWith('/auth/refresh')) return makeRefreshResponse('SYSTEM_ADMIN');
      if (url.includes('/facilities/10/needs/80') && method === 'PUT') {
        const body = JSON.parse(String(init?.body ?? '{}')) as Partial<FacilityNeed>;
        needItems = [{ ...needItems[0], ...body }];
        return jsonResponse({ success: true, data: needItems[0] });
      }
      if (url.includes('/facilities/10/needs')) {
        return jsonResponse({
          success: true,
          data: needItems,
          meta: { current_page: 1, last_page: 1, per_page: 10, total: needItems.length },
        });
      }
      return jsonResponse({ success: true, data: [] });
    });

    renderWithProviders(<NeedsSection facilityId={10} departments={sampleDepartments} />, 'en');

    await waitFor(() => {
      expect(document.documentElement.dir).toBe('ltr');
      expect(screen.getByText('Backup Power Generator')).toBeInTheDocument();
    });

    // SYSTEM_ADMIN sees both Edit and Delete
    expect(screen.getByRole('button', { name: 'Edit' })).toBeInTheDocument();
    expect(screen.getByRole('button', { name: 'Delete' })).toBeInTheDocument();

    const user = userEvent.setup();
    await user.click(screen.getByRole('button', { name: 'Edit' }));

    expect(screen.getByRole('heading', { name: 'Edit Need' })).toBeInTheDocument();
    expect(screen.getByLabelText(/Title \(Arabic\)/)).toHaveValue('مولد كهربائي احتياطي');
    expect(screen.getByLabelText('Status')).toHaveValue('OPEN');

    // Target date before reported date rejected locally
    await user.clear(screen.getByLabelText('Target Date'));
    await user.type(screen.getByLabelText('Target Date'), '2026-11-01');
    await user.click(screen.getByRole('button', { name: 'Save' }));
    expect(screen.getByText('Target date cannot precede the reported date.')).toBeInTheDocument();

    // Valid status transition succeeds
    await user.clear(screen.getByLabelText('Target Date'));
    await user.type(screen.getByLabelText('Target Date'), '2026-12-15');
    await user.selectOptions(screen.getByLabelText('Status'), 'FULFILLED');
    await user.click(screen.getByRole('button', { name: 'Save' }));

    await waitFor(() => {
      expect(screen.getByText('Changes saved successfully.')).toBeInTheDocument();
      const row = screen.getByText('Backup Power Generator').closest('tr');
      expect(within(row!).getByText('Fulfilled')).toBeInTheDocument();
    });
  });

  it('supports StaffListPage create, edit, error handling, and role-sensitive delete control', async () => {
    let staffList: StaffMember[] = [
      {
        id: 201,
        employee_code: 'DOC-101',
        full_name_ar: 'د. سارة أحمد',
        full_name_en: 'Dr. Sara Ahmed',
        cadre_category: 'SPECIALIST',
        specialization_ar: 'باطنية',
        specialization_en: 'Internal Medicine',
        license_number: 'SMC-4455',
        employment_type: 'PERMANENT',
        employment_status: 'ACTIVE',
        primary_facility_id: 10,
        primary_facility: { id: 10, code: 'KOSTI-TH-01', name_ar: 'مستشفى كوستي التعليمي', name_en: 'Kosti Teaching Hospital' },
        private_phone: '+249911111111',
        private_email: 'sara@example.com',
        national_id_masked: null,
        notes: null,
        created_at: '2026-11-27T08:00:00Z',
        updated_at: '2026-11-27T08:00:00Z',
      },
    ];

    vi.spyOn(globalThis, 'fetch').mockImplementation(async (input, init) => {
      const url = typeof input === 'string' ? input : input.toString();
      const method = init?.method ?? 'GET';
      if (url.endsWith('/auth/refresh')) return makeRefreshResponse('MINISTRY_USER');
      if (url.includes('/facilities')) {
        return jsonResponse({
          success: true,
          data: [makeFacility()],
          meta: { current_page: 1, last_page: 1, per_page: 100, total: 1 },
        });
      }
      if (url.endsWith('/staff/201') && method === 'PUT') {
        const body = JSON.parse(String(init?.body ?? '{}')) as Partial<StaffMember>;
        if (body.license_number === 'TRIGGER_FAIL') {
          return jsonResponse(
            { success: false, data: null, error: { code: 'VALIDATION_ERROR', message: 'بيانات مكررة' } },
            422
          );
        }
        staffList = [{ ...staffList[0], ...body }];
        return jsonResponse({ success: true, data: staffList[0] });
      }
      if (url.endsWith('/staff') && method === 'POST') {
        const body = JSON.parse(String(init?.body ?? '{}')) as Partial<StaffMember>;
        const added: StaffMember = {
          ...staffList[0],
          id: 202,
          employee_code: body.employee_code ?? 'NUR-202',
          full_name_ar: body.full_name_ar ?? 'ممرض خالد',
          cadre_category: body.cadre_category ?? 'NURSE',
        };
        staffList = [...staffList, added];
        return jsonResponse({ success: true, data: added }, 201);
      }
      if (url.includes('/staff')) {
        return jsonResponse({
          success: true,
          data: staffList,
          meta: { current_page: 1, last_page: 1, per_page: 15, total: staffList.length },
        });
      }
      return jsonResponse({ success: true, data: [] });
    });

    renderAppRoute('/dashboard/staff');

    await waitFor(() => {
      expect(screen.getByText('د. سارة أحمد')).toBeInTheDocument();
    });

    // MINISTRY_USER does NOT see Delete button, DOES see Edit
    expect(screen.queryByRole('button', { name: 'حذف' })).not.toBeInTheDocument();

    const user = userEvent.setup();
    await user.click(screen.getByRole('button', { name: 'تعديل' }));

    expect(screen.getByRole('heading', { name: 'تعديل بيانات الكادر' })).toBeInTheDocument();
    expect(screen.getByLabelText(/الرمز الوظيفي/)).toHaveValue('DOC-101');
    expect(screen.getByLabelText('رقم الترخيص المهني')).toHaveValue('SMC-4455');

    // Error state displayed when backend rejects
    await user.clear(screen.getByLabelText('رقم الترخيص المهني'));
    await user.type(screen.getByLabelText('رقم الترخيص المهني'), 'TRIGGER_FAIL');
    await user.click(screen.getByRole('button', { name: 'حفظ' }));

    await waitFor(() => {
      expect(screen.getByText('بيانات مكررة')).toBeInTheDocument();
    });

    // Successful edit saves and displays refreshed full_name_ar & phone
    await user.clear(screen.getByLabelText('رقم الترخيص المهني'));
    await user.type(screen.getByLabelText('رقم الترخيص المهني'), 'SMC-9999');
    await user.clear(screen.getByLabelText('الهاتف الخاص (سري)'));
    await user.type(screen.getByLabelText('الهاتف الخاص (سري)'), '+249922222222');
    await user.click(screen.getByRole('button', { name: 'حفظ' }));

    await waitFor(() => {
      expect(screen.getByText('تم حفظ التغييرات بنجاح.')).toBeInTheDocument();
      expect(screen.getByText('+249922222222')).toBeInTheDocument();
    });

    // Create new staff member flow
    await user.click(screen.getByRole('button', { name: 'إضافة كادر جديد' }));
    await user.type(screen.getByLabelText(/الرمز الوظيفي/), 'NUR-202');
    await user.type(screen.getByLabelText(/الاسم الكامل بالعربية/), 'ممرض خالد علي');
    await user.click(screen.getByRole('button', { name: 'حفظ' }));

    await waitFor(() => {
      expect(screen.getByText('ممرض خالد علي')).toBeInTheDocument();
    });
  });

  it('manages staff assignments including current-only filtering and ending an active assignment', async () => {
    let assignments = [
      {
        id: 301,
        staff_member_id: 201,
        facility_id: 10,
        facility_department_id: 101,
        assignment_role_ar: 'طبيب مناوب طوارئ',
        assignment_role_en: 'ER Physician',
        start_date: '2026-11-01',
        end_date: null as string | null,
        is_current: true,
        status: 'ACTIVE',
        notes: null,
        staff_member: { id: 201, employee_code: 'DOC-101', full_name_ar: 'د. سارة أحمد', full_name_en: 'Dr. Sara Ahmed', cadre_category: 'SPECIALIST' },
        facility: { id: 10, code: 'KOSTI-TH-01', name_ar: 'مستشفى كوستي التعليمي', name_en: 'Kosti Teaching Hospital' },
      },
    ];

    const fetchMock = vi.spyOn(globalThis, 'fetch').mockImplementation(async (input, init) => {
      const url = typeof input === 'string' ? input : input.toString();
      const method = init?.method ?? 'GET';
      if (url.endsWith('/auth/refresh')) return makeRefreshResponse('MINISTRY_USER');
      if (url.includes('/staff-assignments/301/end') && method === 'POST') {
        assignments = [
          {
            ...assignments[0],
            is_current: false,
            status: 'COMPLETED',
            end_date: '2026-11-27',
          },
        ];
        return jsonResponse({ success: true, data: assignments[0] });
      }
      if (url.includes('/staff-assignments')) {
        return jsonResponse({
          success: true,
          data: assignments,
          meta: { current_page: 1, last_page: 1, per_page: 15, total: 1 },
        });
      }
      if (url.includes('/facilities/10/departments')) {
        return jsonResponse({ success: true, data: sampleDepartments });
      }
      if (url.includes('/facilities')) {
        return jsonResponse({ success: true, data: [makeFacility()] });
      }
      if (url.includes('/staff')) {
        return jsonResponse({
          success: true,
          data: [
            {
              id: 201,
              employee_code: 'DOC-101',
              full_name_ar: 'د. سارة أحمد',
              full_name_en: 'Dr. Sara Ahmed',
              cadre_category: 'SPECIALIST',
              employment_type: 'PERMANENT',
              employment_status: 'ACTIVE',
              primary_facility_id: 10,
              private_phone: null,
              private_email: null,
              national_id_masked: null,
              specialization_ar: null,
              specialization_en: null,
              license_number: null,
              notes: null,
              created_at: '2026-11-27T08:00:00Z',
              updated_at: '2026-11-27T08:00:00Z',
            },
          ],
        });
      }
      return jsonResponse({ success: true, data: [] });
    });

    renderAppRoute('/dashboard/assignments');

    await waitFor(() => {
      expect(screen.getByText('طبيب مناوب طوارئ')).toBeInTheDocument();
      expect(screen.getByText('ساري')).toBeInTheDocument();
    });

    const user = userEvent.setup();
    await user.click(screen.getByRole('checkbox', { name: 'التكليفات الحالية فقط' }));

    await waitFor(() => {
      expect(fetchMock.mock.calls.some(([u]) => String(u).includes('is_current=true'))).toBe(true);
    });

    await user.click(screen.getByRole('button', { name: 'إنهاء التكليف' }));

    await waitFor(() => {
      expect(screen.getByText('مكتمل')).toBeInTheDocument();
      expect(screen.queryByRole('button', { name: 'إنهاء التكليف' })).not.toBeInTheDocument();
    });
  });
});
