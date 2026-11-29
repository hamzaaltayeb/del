import React from 'react';
import { render, screen, waitFor, within } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { MemoryRouter } from 'react-router-dom';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { ErrorBoundary } from '../components/ErrorBoundary';
import { AuthProvider } from '../contexts/AuthContext';
import { I18nProvider } from '../contexts/I18nContext';
import { LaboratoryPage } from '../features/admin/phase3/LaboratoryPage';
import { OxygenPage } from '../features/admin/phase3/OxygenPage';
import { PharmacyPage } from '../features/admin/phase3/PharmacyPage';
import { WarehousePage } from '../features/admin/phase3/WarehousePage';
import { clearInMemoryAuthTokens } from '../services/apiClient';
import { UserRole } from '../types/api';

function jsonResponse(body: unknown, status = 200): Response {
  return new Response(JSON.stringify(body), {
    status,
    headers: { 'Content-Type': 'application/json' },
  });
}

function renderWithProviders(ui: React.ReactElement) {
  return render(
    <ErrorBoundary>
      <I18nProvider>
        <AuthProvider>
          <MemoryRouter>{ui}</MemoryRouter>
        </AuthProvider>
      </I18nProvider>
    </ErrorBoundary>
  );
}

function mockAuthFetch(
  role: UserRole,
  handler: (url: string, method: string, init?: RequestInit) => Response | Promise<Response>
) {
  const fetchMock = vi.fn(async (input: RequestInfo | URL, init?: RequestInit) => {
    const url = typeof input === 'string' ? input : input.toString();
    const method = (init?.method ?? 'GET').toUpperCase();

    const authUser = {
      id: role === 'SYSTEM_ADMIN' ? 1 : 2,
      full_name: role === 'SYSTEM_ADMIN' ? 'Admin' : 'Ministry',
      email: 'user@health.gov.sd',
      role,
      is_active: true,
      last_login_at: null,
      created_at: '2026-11-28T00:00:00Z',
    };

    if (url.includes('/auth/refresh')) {
      return jsonResponse({
        success: true,
        data: { access_token: 'test-jwt', csrf_token: 'test-csrf', user: authUser },
      });
    }
    if (url.includes('/auth/me')) {
      return jsonResponse({ success: true, data: authUser });
    }

    return handler(url, method, init);
  });

  vi.stubGlobal('fetch', fetchMock);
  return fetchMock;
}

describe('Phase 3 Audit Remediation Frontend Tests', () => {
  beforeEach(() => {
    localStorage.clear();
    sessionStorage.clear();
    clearInMemoryAuthTokens();
  });

  afterEach(() => {
    vi.unstubAllGlobals();
    vi.restoreAllMocks();
  });

  it('PharmacyPage renders item-level alert tables, loading state, low_stock_only filter, and cross-facility emergency control', async () => {
    const user = userEvent.setup();
    let resolveAlerts!: (res: Response) => void;

    const fetchMock = mockAuthFetch('SYSTEM_ADMIN', (url, method, init) => {
      if (url.includes('/warehouses')) {
        return jsonResponse({
          success: true,
          data: [
            {
              id: 1,
              code: 'WH-A',
              name_ar: 'صيدلية كوستي',
              name_en: 'Kosti Pharmacy',
              warehouse_type: 'PHARMACY_STORE',
              facility_id: 1,
              locality_id: 1,
              facility_department_id: null,
              is_active: true,
              notes: null,
              created_at: '2026-11-28',
              updated_at: '2026-11-28',
            },
          ],
        });
      }
      if (url.includes('/reference/medicines')) {
        return jsonResponse({
          success: true,
          data: [{ id: 10, code: 'MED_1', generic_name_ar: 'باراسيتامول', generic_name_en: 'Paracetamol', dosage_form: 'Tablet', strength: '500 mg' }],
        });
      }
      if (url.includes('/facilities') && !url.includes('/departments')) {
        return jsonResponse({
          success: true,
          data: [
            { id: 1, code: 'FAC-1', name_ar: 'مستشفى كوستي', name_en: 'Kosti Hospital' },
            { id: 2, code: 'FAC-2', name_ar: 'مستشفى ربك', name_en: 'Rabak Hospital' },
          ],
        });
      }
      if (url.includes('/inventory/batches')) {
        return jsonResponse({
          success: true,
          data: [],
          meta: { current_page: 1, last_page: 1, per_page: 15, total: 0 },
        });
      }
      if (url.includes('/inventory/alerts')) {
        return new Promise<Response>((resolve) => {
          resolveAlerts = resolve;
        });
      }
      if (url.includes('/inventory/issue-fefo') && method === 'POST') {
        const parsed = JSON.parse(String(init?.body ?? '{}'));
        expect(parsed.allow_cross_facility_emergency).toBe(true);
        return jsonResponse({
          success: true,
          data: {
            reference_code: 'EMRG-001',
            is_cross_facility_emergency: true,
            total_issued: 2,
            allocations: [{ batch_id: 102, batch_number: 'NEAR-BATCH-1', expiry_date: '2026-12-15', quantity_issued: 2, balance_after: 13 }],
          },
        });
      }
      return jsonResponse({ success: true, data: [] });
    });

    renderWithProviders(<PharmacyPage />);

    // Toggle low-stock filter
    const lowStockCheckbox = await screen.findByRole('checkbox', { name: 'مخزون منخفض فقط' });
    await user.click(lowStockCheckbox);
    await waitFor(() => {
      expect(fetchMock.mock.calls.some(([u]) => String(u).includes('low_stock_only=true'))).toBe(true);
    });

    // Switch to Alerts tab -> verify loading indicator displays while request is pending, then resolve & check item tables
    await user.click(screen.getByRole('button', { name: 'التنبيهات والمراقبة' }));
    await waitFor(() => {
      expect(screen.getByText('جارٍ تحميل التنبيهات...')).toBeInTheDocument();
    });

    resolveAlerts(
      jsonResponse({
        success: true,
        data: {
          days_window: 90,
          counts: { expired: 1, near_expiry: 1, low_stock: 1, zero_stock: 1 },
          expired: [{ id: 101, warehouse_id: 1, item_type: 'MEDICINE', batch_number: 'EXP-BATCH-1', unit_of_measure: 'BOX', quantity_received: '20', quantity_remaining: '5', low_stock_threshold: '10', expiry_date: '2026-01-01', received_at: '2026-11-28', warehouse: { id: 1, code: 'WH-A', name_ar: 'صيدلية كوستي', name_en: 'Kosti Pharmacy', warehouse_type: 'PHARMACY_STORE', facility_id: 1 }, medicine: { id: 10, code: 'MED_1', generic_name_ar: 'باراسيتامول', generic_name_en: 'Paracetamol', dosage_form: 'Tablet', strength: '500 mg' } }],
          near_expiry: [{ id: 102, warehouse_id: 1, item_type: 'MEDICINE', batch_number: 'NEAR-BATCH-1', unit_of_measure: 'BOX', quantity_received: '20', quantity_remaining: '15', low_stock_threshold: '5', expiry_date: '2026-12-15', received_at: '2026-11-28' }],
          low_stock: [{ id: 103, warehouse_id: 1, item_type: 'MEDICINE', batch_number: 'LOW-BATCH-1', unit_of_measure: 'BOX', quantity_received: '20', quantity_remaining: '3', low_stock_threshold: '10', expiry_date: '2027-06-01', received_at: '2026-11-28' }],
          zero_stock: [{ id: 104, warehouse_id: 1, item_type: 'MEDICINE', batch_number: 'ZERO-BATCH-1', unit_of_measure: 'BOX', quantity_received: '20', quantity_remaining: '0', low_stock_threshold: '5', expiry_date: '2027-06-01', received_at: '2026-11-28' }],
        },
      })
    );

    await waitFor(() => {
      expect(screen.getByText('EXP-BATCH-1')).toBeInTheDocument();
      expect(screen.getByText('NEAR-BATCH-1')).toBeInTheDocument();
      expect(screen.getByText('LOW-BATCH-1')).toBeInTheDocument();
      expect(screen.getByText('ZERO-BATCH-1')).toBeInTheDocument();
    });

    // Switch to FEFO Issue tab & trigger cross-facility warning + emergency flag
    await user.click(screen.getByRole('button', { name: 'صرف بنظام FEFO' }));
    const selects = screen.getAllByRole('combobox');
    await user.selectOptions(selects[0], '1');
    await user.selectOptions(selects[1], '10');
    await user.selectOptions(selects[2], '2'); // Facility 2 != Warehouse 1's facility 1

    await waitFor(() => {
      expect(screen.getByText(/الصرف بين منشآت مختلفة يتطلب تحويل مخزني/)).toBeInTheDocument();
    });
    await user.click(screen.getByRole('checkbox', { name: /إذن صرف طارئ عابر للمنشآت/ }));
    await user.click(screen.getByRole('button', { name: 'تنفيذ الصرف بنظام FEFO' }));
    await waitFor(() => {
      expect(fetchMock.mock.calls.some(([u]) => String(u).includes('/inventory/issue-fefo'))).toBe(true);
      expect(screen.getByText('NEAR-BATCH-1')).toBeInTheDocument();
    });
  });

  it('WarehousePage supports edit, deactivate, reconciliation view, multi-item transfer, discrepancy check, and cancellation', async () => {
    const user = userEvent.setup();

    const warehouseRows = [
      { id: 1, code: 'WH-C', name_ar: 'المستودع المركزي', name_en: 'Central', warehouse_type: 'CENTRAL_WAREHOUSE', facility_id: null, locality_id: 1, facility_department_id: null, is_active: true, notes: null, created_at: '2026-11-28', updated_at: '2026-11-28' },
      { id: 2, code: 'WH-F', name_ar: 'مخزن كوستي', name_en: 'Kosti Store', warehouse_type: 'FACILITY_STORE', facility_id: 1, locality_id: 1, facility_department_id: null, is_active: true, notes: null, created_at: '2026-11-28', updated_at: '2026-11-28' },
    ];

    const transferRows = [
      {
        id: 7,
        transfer_reference: 'TRF-REM-7',
        source_warehouse_id: 1,
        destination_warehouse_id: 2,
        status: 'DISPATCHED',
        notes: null,
        discrepancy_notes: null,
        dispatched_at: '2026-11-28',
        received_at: null,
        source_warehouse: { id: 1, code: 'WH-C', name_ar: 'المستودع المركزي', name_en: 'Central' },
        destination_warehouse: { id: 2, code: 'WH-F', name_ar: 'مخزن كوستي', name_en: 'Kosti Store' },
        items: [{ id: 70, transfer_id: 7, source_batch_id: 11, destination_batch_id: null, quantity_dispatched: '20.000', quantity_received: '0.000', discrepancy_quantity: '0.000', discrepancy_reason: null, source_batch: { batch_number: 'B-11' } }],
      },
    ];

    let capturedPutPayload: Record<string, unknown> | null = null;
    let capturedDispatchPayload: Record<string, unknown> | null = null;
    let capturedConfirmPayload: Record<string, unknown> | null = null;

    const fetchMock = mockAuthFetch('SYSTEM_ADMIN', (url, method, init) => {
      const whDetailMatch = url.match(/\/warehouses\/(\d+)$/);
      if (whDetailMatch && method === 'GET') {
        const wh = warehouseRows.find((w) => w.id === Number(whDetailMatch[1])) ?? warehouseRows[0];
        return jsonResponse({
          success: true,
          data: {
            warehouse: wh,
            stock_reconciliation: { batch_remaining_total: 100, ledger_delta_total: 100, is_consistent: true },
          },
        });
      }
      if (whDetailMatch && method === 'PUT') {
        const id = Number(whDetailMatch[1]);
        const body = JSON.parse(String(init?.body ?? '{}')) as Record<string, unknown>;
        if (id === 1) {
          capturedPutPayload = body;
        }
        const idx = warehouseRows.findIndex((w) => w.id === id);
        if (idx >= 0) {
          warehouseRows[idx] = { ...warehouseRows[idx], ...body };
        }
        return jsonResponse({ success: true, data: warehouseRows[idx] });
      }
      if (url.includes('/warehouses') && method === 'GET') {
        return jsonResponse({
          success: true,
          data: [...warehouseRows],
        });
      }
      if (url.includes('/inventory/batches')) {
        return jsonResponse({
          success: true,
          data: [
            { id: 11, warehouse_id: 1, item_type: 'MEDICINE', batch_number: 'B-11', unit_of_measure: 'BOX', quantity_received: '50', quantity_remaining: '50', low_stock_threshold: '5', received_at: '2026-11-28' },
            { id: 12, warehouse_id: 1, item_type: 'MEDICINE', batch_number: 'B-12', unit_of_measure: 'BOX', quantity_received: '40', quantity_remaining: '40', low_stock_threshold: '5', received_at: '2026-11-28' },
          ],
        });
      }
      if (url.includes('/warehouse-transfers') && method === 'GET') {
        return jsonResponse({
          success: true,
          data: [...transferRows],
        });
      }
      if (url.endsWith('/warehouse-transfers') && method === 'POST') {
        const parsed = JSON.parse(String(init?.body ?? '{}')) as Record<string, unknown>;
        capturedDispatchPayload = parsed;
        const created = {
          id: 8,
          transfer_reference: 'TRF-8',
          source_warehouse_id: 1,
          destination_warehouse_id: 2,
          status: 'DISPATCHED',
          notes: null,
          discrepancy_notes: null,
          dispatched_at: '2026-11-28',
          received_at: null,
          source_warehouse: { id: 1, code: 'WH-C', name_ar: 'المستودع المركزي المحدث', name_en: 'Central' },
          destination_warehouse: { id: 2, code: 'WH-F', name_ar: 'مخزن كوستي', name_en: 'Kosti Store' },
          items: [
            { id: 80, transfer_id: 8, source_batch_id: 11, destination_batch_id: null, quantity_dispatched: '1.000', quantity_received: '0.000', discrepancy_quantity: '0.000', discrepancy_reason: null, source_batch: { batch_number: 'B-11' } },
            { id: 81, transfer_id: 8, source_batch_id: 12, destination_batch_id: null, quantity_dispatched: '1.000', quantity_received: '0.000', discrepancy_quantity: '0.000', discrepancy_reason: null, source_batch: { batch_number: 'B-12' } },
          ],
        };
        transferRows.unshift(created);
        return jsonResponse({ success: true, data: created }, 201);
      }
      if (url.includes('/warehouse-transfers/7/confirm-receipt') && method === 'POST') {
        capturedConfirmPayload = JSON.parse(String(init?.body ?? '{}')) as Record<string, unknown>;
        transferRows[transferRows.findIndex((t) => t.id === 7)].status = 'PARTIALLY_RECEIVED';
        return jsonResponse({ success: true, data: transferRows[transferRows.findIndex((t) => t.id === 7)] });
      }
      if (url.includes('/warehouse-transfers/8/cancel') && method === 'POST') {
        const parsed = JSON.parse(String(init?.body ?? '{}'));
        expect(parsed.reason).toBe('Cancelled due to route closure');
        transferRows[transferRows.findIndex((t) => t.id === 8)].status = 'CANCELLED';
        return jsonResponse({ success: true, data: transferRows[transferRows.findIndex((t) => t.id === 8)] });
      }
      return jsonResponse({ success: true, data: [] });
    });

    renderWithProviders(<WarehousePage />);

    await waitFor(() => {
      expect(screen.getByText('WH-C')).toBeInTheDocument();
    });

    // Reconciliation check
    await user.click(screen.getAllByRole('button', { name: 'المطابقة والتفاصيل' })[0]);
    await waitFor(() => {
      expect(screen.getByText('مطابقة دفتر المخزون للمستودع — المستودع المركزي')).toBeInTheDocument();
      expect(screen.getByText('مطابقة دفتر الأستاذ مع أرصدة التشغيلات سليمة')).toBeInTheDocument();
    });

    // Edit warehouse -> mutate name -> click real Save button -> confirm PUT payload + updated table cell
    await user.click(screen.getAllByRole('button', { name: 'تعديل' })[0]);
    const editNameInput = screen.getByTestId('warehouse-edit-name-ar');
    await user.clear(editNameInput);
    await user.type(editNameInput, 'المستودع المركزي المحدث');
    await user.click(screen.getByTestId('warehouse-edit-save'));
    await waitFor(() => {
      expect(capturedPutPayload).not.toBeNull();
      expect(capturedPutPayload?.name_ar).toBe('المستودع المركزي المحدث');
      expect(screen.getByText('المستودع المركزي المحدث')).toBeInTheDocument();
    });

    // Deactivate WH-F -> verify UI toggles to معطل / إعادة تفعيل
    await user.click(screen.getAllByRole('button', { name: 'تعطيل' })[1]);
    await waitFor(() => {
      expect(screen.getByText('معطل')).toBeInTheDocument();
      expect(screen.getByRole('button', { name: 'إعادة تفعيل' })).toBeInTheDocument();
    });

    // Transfers tab: test multi-item dispatch with TWO distinct batches from source warehouse 1
    await user.click(screen.getByRole('button', { name: 'التحويلات المخزنية' }));
    await waitFor(() => {
      expect(screen.getByText('TRF-REM-7')).toBeInTheDocument();
    });

    // Select source & destination warehouse first, pick batch 11 in row 1, add 2nd row, verify options contain 12 & select 12
    await user.selectOptions(screen.getByLabelText(/المستودع المُرسل/), '1');
    await user.selectOptions(screen.getByLabelText(/المستودع المُستقبل/), '2');
    const batch1Select = screen.getByLabelText(/التشغيلة المصدر #1/);
    await user.selectOptions(batch1Select, '11');

    await user.click(screen.getByRole('button', { name: '+ إضافة تشغيلة أخرى' }));
    const batch2Select = screen.getByLabelText(/التشغيلة المصدر #2/) as HTMLSelectElement;
    const batch2Options = Array.from(batch2Select.options).map((o) => o.value);
    expect(batch2Options).toContain('11');
    expect(batch2Options).toContain('12');
    await user.selectOptions(batch2Select, '12');

    await user.click(screen.getByRole('button', { name: 'إرسال تحويل مخزني' }));
    await waitFor(() => {
      expect(capturedDispatchPayload).not.toBeNull();
      expect(capturedDispatchPayload?.items).toEqual([
        { source_batch_id: 11, quantity: 1 },
        { source_batch_id: 12, quantity: 1 },
      ]);
      expect(screen.getByText('TRF-8')).toBeInTheDocument();
    });

    // Discrepancy check on TRF-REM-7: partial qty without reason -> client validation blocks; with reason -> submits
    const trf7Row = screen.getByText('TRF-REM-7').closest('tr')!;
    await user.click(within(trf7Row).getByRole('button', { name: 'تأكيد الاستلام' }));
    const receivedInput = screen.getByLabelText(/الكمية المستلمة فعلياً/);
    await user.clear(receivedInput);
    await user.type(receivedInput, '18');
    await user.click(screen.getAllByRole('button', { name: 'تأكيد الاستلام' })[0]);
    await waitFor(() => {
      expect(screen.getByText(/يجب توثيق سبب الفرق عندما تكون الكمية المستلمة أقل من الكمية المرسلة/)).toBeInTheDocument();
    });
    expect(fetchMock.mock.calls.some(([u]) => String(u).includes('/confirm-receipt'))).toBe(false);

    await user.type(screen.getByLabelText(/سبب الفرق/), 'Broken ampoules');
    await user.click(screen.getAllByRole('button', { name: 'تأكيد الاستلام' })[0]);
    await waitFor(() => {
      expect(capturedConfirmPayload).not.toBeNull();
      expect(capturedConfirmPayload?.items).toEqual([
        { transfer_item_id: 70, quantity_received: 18, discrepancy_reason: 'Broken ampoules' },
      ]);
      expect(within(screen.getByText('TRF-REM-7').closest('tr')!).getByText('مستلم جزئياً (بفروقات)')).toBeInTheDocument();
    });

    // Cancel DISPATCHED transfer TRF-8 with reason and confirm status becomes ملغى
    const trf8Row = screen.getByText('TRF-8').closest('tr')!;
    await user.click(within(trf8Row).getByRole('button', { name: 'إلغاء التحويل' }));
    const reasonInput = screen.getByLabelText(/سبب الإلغاء/);
    await user.type(reasonInput, 'Cancelled due to route closure');
    await user.click(screen.getByRole('button', { name: 'تأكيد إلغاء التحويل' }));
    await waitFor(() => {
      expect(fetchMock.mock.calls.some(([u]) => String(u).includes('/warehouse-transfers/8/cancel'))).toBe(true);
      expect(within(screen.getByText('TRF-8').closest('tr')!).getByText('ملغى')).toBeInTheDocument();
    });
  });

  it('OxygenPage restricts RETURN to_status options and exposes cross-facility TRANSFER fields', async () => {
    const user = userEvent.setup();
    const cylinderRow = {
      id: 1,
      facility_id: 1,
      warehouse_id: null as number | null,
      facility_department_id: null as number | null,
      serial_number: 'OXY-900',
      capacity_liters: '40.00',
      gas_type: 'MEDICAL_OXYGEN',
      status: 'IN_USE',
      current_location_note: 'ICU',
      last_filled_at: null,
      last_inspected_at: null,
      notes: null,
      facility: { id: 1, code: 'FAC-1', name_ar: 'مستشفى كوستي', name_en: 'Kosti Hospital' },
    };

    const fetchMock = mockAuthFetch('MINISTRY_USER', (url, method, init) => {
      if (url.includes('/facilities') && !url.includes('/departments')) {
        return jsonResponse({
          success: true,
          data: [
            { id: 1, code: 'FAC-1', name_ar: 'مستشفى كوستي', name_en: 'Kosti Hospital' },
            { id: 2, code: 'FAC-2', name_ar: 'مستشفى ربك', name_en: 'Rabak Hospital' },
          ],
        });
      }
      if (url.includes('/warehouses')) {
        return jsonResponse({
          success: true,
          data: [{ id: 5, code: 'WH-OXY-2', name_ar: 'مخزن أكسجين ربك', name_en: 'Rabak Oxygen Store', warehouse_type: 'OXYGEN_STORE', facility_id: 2, locality_id: 2, is_active: true, created_at: '2026-11-28', updated_at: '2026-11-28' }],
        });
      }
      if (url.includes('/facilities/2/departments')) {
        return jsonResponse({
          success: true,
          data: [{ id: 20, facility_id: 2, department_catalog: { id: 1, code: 'OXYGEN', name_ar: 'وحدة الأكسجين', name_en: 'Oxygen Unit' } }],
        });
      }
      if (url.includes('/oxygen-cylinders/1/transition') && method === 'POST') {
        const parsed = JSON.parse(String(init?.body ?? '{}'));
        expect(parsed.movement_type).toBe('TRANSFER');
        expect(parsed.to_facility_id).toBe(2);
        expect(parsed.to_department_id).toBe(20);
        expect(parsed.warehouse_id).toBe(5);
        expect(parsed.current_location_note).toBeNull();
        cylinderRow.facility_id = 2;
        cylinderRow.facility_department_id = 20;
        cylinderRow.warehouse_id = 5;
        cylinderRow.current_location_note = '';
        cylinderRow.status = 'FULL';
        cylinderRow.facility = { id: 2, code: 'FAC-2', name_ar: 'مستشفى ربك', name_en: 'Rabak Hospital' };
        return jsonResponse({ success: true, data: cylinderRow });
      }
      if (url.includes('/oxygen-cylinders')) {
        return jsonResponse({
          success: true,
          data: [cylinderRow],
          summary: { full: 0, empty: 0, in_use: 1, maintenance: 0, damaged: 0, withdrawn: 0 },
          meta: { current_page: 1, last_page: 1, per_page: 15, total: 1 },
        });
      }
      return jsonResponse({ success: true, data: [] });
    });

    renderWithProviders(<OxygenPage />);

    await waitFor(() => {
      expect(screen.getByText('OXY-900')).toBeInTheDocument();
    });

    await user.click(screen.getByRole('button', { name: 'تنفيذ حركة' }));

    // Switch to RETURN and confirm only EMPTY/FULL/DAMAGED appear in returnTargetStatus select
    const movSelect = screen.getByLabelText('نوع الحركة');
    await user.selectOptions(movSelect, 'RETURN');

    const returnStatusSelect = screen.getByLabelText('الحالة بعد الإرجاع') as HTMLSelectElement;
    const optionValues = Array.from(returnStatusSelect.options).map((o) => o.value);
    expect(optionValues).toEqual(['EMPTY', 'FULL', 'DAMAGED']);

    // Selecting DAMAGED without reason blocks client submit with clear message
    await user.selectOptions(returnStatusSelect, 'DAMAGED');
    await user.click(screen.getByRole('button', { name: 'حفظ' }));
    await waitFor(() => {
      expect(screen.getByText(/يجب إدخال سبب واضح عند إرجاع الأسطوانة كـ "تالفة"/)).toBeInTheDocument();
    });

    // Switch to TRANSFER and set facility 2 + department 20 + warehouse 5 (clears stale 'ICU' location note automatically)
    const transitionForm = movSelect.closest('form')!;
    await user.selectOptions(movSelect, 'TRANSFER');
    await user.selectOptions(within(transitionForm).getByLabelText('المنشأة المستلمة'), '2');
    await waitFor(() => {
      expect(screen.getByText(/سيتم نقل ملكية الأسطوانة للمنشأة المحددة/)).toBeInTheDocument();
      expect(within(transitionForm).getByRole('option', { name: 'وحدة الأكسجين' })).toBeInTheDocument();
    });
    expect((within(transitionForm).getByLabelText('الموقع الحالي') as HTMLInputElement).value).toBe('');
    await user.selectOptions(within(transitionForm).getByLabelText('القسم المستلم'), '20');
    await user.selectOptions(within(transitionForm).getByLabelText('المخزن المستلم (الوجهة)'), '5');
    await user.click(within(transitionForm).getByRole('button', { name: 'حفظ' }));

    await waitFor(() => {
      expect(fetchMock.mock.calls.some(([u]) => String(u).includes('/oxygen-cylinders/1/transition'))).toBe(true);
      expect(within(screen.getByText('OXY-900').closest('tr')!).getByText('مستشفى ربك')).toBeInTheDocument();
    });
  });

  it('LaboratoryPage supports editing linked equipment/reagent on facility tests and reagent issue destination', async () => {
    const user = userEvent.setup();

    let facilityTestRow: Record<string, unknown> = {
      id: 3,
      facility_id: 1,
      diagnostic_test_catalog_id: 1,
      facility_department_id: null,
      facility_equipment_id: null,
      required_lab_supply_id: 1,
      is_available: true,
      availability_status: 'AVAILABLE',
      notes: null,
      diagnostic_test: { id: 1, code: 'LAB_CBC', name_ar: 'صورة دم كاملة', name_en: 'CBC', category: 'LABORATORY' },
      equipment: null,
      required_lab_supply: { id: 1, code: 'SUP-1', name_ar: 'كاشف CBC', name_en: 'CBC Reagent', category: 'REAGENT', unit_of_measure: 'KIT', is_published: true },
    };

    let capturedPutBody: Record<string, unknown> | null = null;
    let capturedLabIssueBody: Record<string, unknown> | null = null;

    const fetchMock = mockAuthFetch('MINISTRY_USER', (url, method, init) => {
      if (url.includes('/facilities/1/lab-tests/3') && method === 'PUT') {
        capturedPutBody = JSON.parse(String(init?.body ?? '{}')) as Record<string, unknown>;
        facilityTestRow = {
          ...facilityTestRow,
          facility_equipment_id: capturedPutBody.facility_equipment_id ?? null,
          availability_status: capturedPutBody.availability_status ?? 'AVAILABLE',
          is_available: capturedPutBody.is_available ?? true,
          equipment: capturedPutBody.facility_equipment_id === 8
            ? { id: 8, facility_id: 1, name_ar: 'جهاز تحليل الدم', name_en: 'Hematology Analyzer', condition_status: 'GOOD' }
            : null,
        };
        return jsonResponse({ success: true, data: facilityTestRow });
      }
      if (url.includes('/facilities/1/lab-tests')) {
        return jsonResponse({
          success: true,
          data: [facilityTestRow],
        });
      }
      if (url.includes('/facilities/1/equipment')) {
        return jsonResponse({
          success: true,
          data: [{ id: 8, facility_id: 1, name_ar: 'جهاز تحليل الدم', name_en: 'Hematology Analyzer', condition_status: 'GOOD' }],
        });
      }
      if (url.includes('/facilities/1/departments')) {
        return jsonResponse({
          success: true,
          data: [{ id: 15, facility_id: 1, department_catalog: { id: 4, code: 'LABORATORIES', name_ar: 'المعامل والمختبرات', name_en: 'Laboratories' } }],
        });
      }
      if (url.includes('/facilities') && !url.includes('/departments')) {
        return jsonResponse({ success: true, data: [{ id: 1, code: 'FAC-1', name_ar: 'مستشفى كوستي', name_en: 'Kosti Hospital' }] });
      }
      if (url.includes('/reference/diagnostic-tests')) {
        return jsonResponse({ success: true, data: [{ id: 1, code: 'LAB_CBC', name_ar: 'صورة دم كاملة', name_en: 'CBC', category: 'LABORATORY' }] });
      }
      if (url.includes('/lab-supplies')) {
        return jsonResponse({ success: true, data: [{ id: 1, code: 'SUP-1', name_ar: 'كاشف CBC', name_en: 'CBC Reagent', category: 'REAGENT', unit_of_measure: 'KIT', is_published: true }] });
      }
      if (url.includes('/warehouses')) {
        return jsonResponse({
          success: true,
          data: [{ id: 4, code: 'WH-LAB-1', name_ar: 'مخزن معمل كوستي', name_en: 'Kosti Lab Store', warehouse_type: 'LABORATORY_STORE', facility_id: 1, locality_id: 1, is_active: true, created_at: '2026-11-28', updated_at: '2026-11-28' }],
        });
      }
      if (url.includes('/inventory/batches')) {
        return jsonResponse({
          success: true,
          data: [{ id: 30, warehouse_id: 4, item_type: 'LAB_SUPPLY', batch_number: 'REAG-30', unit_of_measure: 'KIT', quantity_received: '20', quantity_remaining: '20', low_stock_threshold: '5', received_at: '2026-11-28', warehouse: { id: 4, code: 'WH-LAB-1', name_ar: 'مخزن معمل كوستي', name_en: 'Kosti Lab Store', warehouse_type: 'LABORATORY_STORE', facility_id: 1 }, lab_supply: { id: 1, code: 'SUP-1', name_ar: 'كاشف CBC', name_en: 'CBC Reagent', category: 'REAGENT', unit_of_measure: 'KIT', is_published: true } }],
          meta: { current_page: 1, last_page: 1, per_page: 15, total: 1 },
        });
      }
      if (url.includes('/inventory/issue-fefo') && method === 'POST') {
        capturedLabIssueBody = JSON.parse(String(init?.body ?? '{}')) as Record<string, unknown>;
        return jsonResponse({ success: true, data: { reference_code: 'ISS-LAB-1', total_issued: 2, allocations: [] } });
      }
      return jsonResponse({ success: true, data: [] });
    });

    renderWithProviders(<LaboratoryPage />);

    await waitFor(() => {
      expect(screen.getByText('صورة دم كاملة')).toBeInTheDocument();
    });

    // Semantic create label should be distinct from edit save label
    expect(screen.getByTestId('facilitytest-create-save')).toHaveTextContent('إنشاء');

    await user.click(screen.getByRole('button', { name: 'تعديل الربط' }));
    const editForm = screen.getByTestId('facilitytest-edit-save').closest('form')!;
    expect(screen.getByText(/تعديل الربط — صورة دم كاملة/)).toBeInTheDocument();

    // Update linked equipment and availability status in the edit form, then click real save button
    await user.selectOptions(within(editForm).getByLabelText(/الجهاز المرتبط/), '8');
    await user.selectOptions(within(editForm).getByLabelText('حالة التوفر'), 'LIMITED');
    await user.click(screen.getByTestId('facilitytest-edit-save'));

    await waitFor(() => {
      expect(capturedPutBody).not.toBeNull();
      expect(capturedPutBody?.facility_equipment_id).toBe(8);
      expect(capturedPutBody?.availability_status).toBe('LIMITED');
      expect(capturedPutBody?.is_available).toBe(true);
      expect(screen.queryByTestId('facilitytest-edit-save')).not.toBeInTheDocument();
      expect(within(screen.getByText('صورة دم كاملة').closest('tr')!).getByText('جهاز تحليل الدم')).toBeInTheDocument();
    });

    // Switch to Supplies tab and test reagent FEFO issue destination facility & department selection
    await user.click(screen.getByRole('button', { name: 'الكواشف والمستهلكات' }));
    await waitFor(() => {
      expect(screen.getByText('REAG-30')).toBeInTheDocument();
    });

    const consumeForm = screen.getByText('صرف كواشف (FEFO)').nextElementSibling as HTMLFormElement;
    await user.selectOptions(within(consumeForm).getByLabelText(/المستودع/), '4');
    await user.selectOptions(within(consumeForm).getByLabelText(/الكاشف المطلوب/), '1');
    await user.selectOptions(within(consumeForm).getByLabelText('المنشأة المستلمة'), '1');
    await waitFor(() => {
      expect(within(consumeForm).getByRole('option', { name: 'المعامل والمختبرات' })).toBeInTheDocument();
    });
    await user.selectOptions(within(consumeForm).getByLabelText('القسم المستلم'), '15');
    await user.click(within(consumeForm).getByRole('button', { name: 'تنفيذ الصرف بنظام FEFO' }));

    await waitFor(() => {
      expect(capturedLabIssueBody).not.toBeNull();
      expect(capturedLabIssueBody?.item_type).toBe('LAB_SUPPLY');
      expect(capturedLabIssueBody?.destination_facility_id).toBe(1);
      expect(capturedLabIssueBody?.destination_department_id).toBe(15);
      expect(fetchMock.mock.calls.some(([u]) => String(u).includes('/inventory/issue-fefo'))).toBe(true);
    });
  });
});
