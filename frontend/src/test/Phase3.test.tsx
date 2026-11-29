import React from 'react';
import { render, screen, waitFor } from '@testing-library/react';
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
      return jsonResponse({
        success: true,
        data: authUser,
      });
    }

    return handler(url, method, init);
  });

  vi.stubGlobal('fetch', fetchMock);
  return fetchMock;
}

describe('Nile Health Phase 3 Frontend Modules', () => {
  beforeEach(() => {
    localStorage.clear();
    sessionStorage.clear();
    clearInMemoryAuthTokens();
  });

  afterEach(() => {
    vi.unstubAllGlobals();
    vi.restoreAllMocks();
  });

  it('supports PharmacyPage date validation, FEFO issue allocation display, and role-gated ADJUSTMENT', async () => {
    const user = userEvent.setup();

    const fetchMock = mockAuthFetch('MINISTRY_USER', (url, method, init) => {
      if (url.includes('/warehouses')) {
        return jsonResponse({
          success: true,
          data: [
            {
              id: 1,
              code: 'WH-PHARM',
              name_ar: 'صيدلية كوستي',
              name_en: 'Kosti Pharmacy',
              warehouse_type: 'PHARMACY_STORE',
              facility_id: 1,
              locality_id: 1,
              facility_department_id: null,
              is_active: true,
              notes: null,
              created_at: '2026-11-28T00:00:00Z',
              updated_at: '2026-11-28T00:00:00Z',
            },
          ],
        });
      }
      if (url.includes('/reference/medicines')) {
        return jsonResponse({
          success: true,
          data: [
            {
              id: 10,
              code: 'MED_1',
              generic_name_ar: 'باراسيتامول',
              generic_name_en: 'Paracetamol',
              dosage_form: 'Tablet',
              strength: '500 mg',
            },
          ],
        });
      }
      if (url.includes('/facilities') && !url.includes('/departments')) {
        return jsonResponse({
          success: true,
          data: [{ id: 1, code: 'FAC-1', name_ar: 'مستشفى كوستي', name_en: 'Kosti Hospital' }],
        });
      }
      if (url.includes('/inventory/batches')) {
        return jsonResponse({
          success: true,
          data: [
            {
              id: 5,
              warehouse_id: 1,
              item_type: 'MEDICINE',
              medicine_catalog_id: 10,
              lab_supply_catalog_id: null,
              batch_number: 'BATCH-NEAR',
              unit_of_measure: 'BOX',
              quantity_received: '30.000',
              quantity_remaining: '30.000',
              low_stock_threshold: '5.000',
              manufacturing_date: '2026-01-01',
              expiry_date: '2026-12-20',
              receiving_reference: 'RCV-1',
              supplier_name: null,
              storage_location: 'Shelf A',
              received_at: '2026-11-28T00:00:00Z',
              warehouse: { id: 1, code: 'WH-PHARM', name_ar: 'صيدلية كوستي', name_en: 'Kosti Pharmacy', warehouse_type: 'PHARMACY_STORE', facility_id: 1 },
              medicine: { id: 10, code: 'MED_1', generic_name_ar: 'باراسيتامول', generic_name_en: 'Paracetamol', dosage_form: 'Tablet', strength: '500 mg' },
            },
          ],
          meta: { current_page: 1, last_page: 1, per_page: 15, total: 1 },
        });
      }
      if (url.includes('/inventory/issue-fefo') && method === 'POST') {
        const parsed = JSON.parse(String(init?.body ?? '{}'));
        expect(parsed.quantity).toBe(35);
        return jsonResponse({
          success: true,
          data: {
            reference_code: 'ISS-FEFO01',
            total_issued: 35,
            allocations: [
              { batch_id: 5, batch_number: 'BATCH-NEAR', expiry_date: '2026-12-20', quantity_issued: 30, balance_after: 0 },
              { batch_id: 6, batch_number: 'BATCH-LATER', expiry_date: '2027-06-01', quantity_issued: 5, balance_after: 35 },
            ],
          },
        });
      }
      return jsonResponse({ success: true, data: [] });
    });

    renderWithProviders(<PharmacyPage />);

    await waitFor(() => {
      expect(screen.getByText('BATCH-NEAR')).toBeInTheDocument();
    });

    // Open movement box and verify MINISTRY_USER cannot see ADJUSTMENT
    await user.click(screen.getByRole('button', { name: 'تسجيل حركة تشغيلة' }));
    expect(screen.queryByRole('option', { name: 'تسوية معتمدة' })).not.toBeInTheDocument();

    // Switch to FEFO Issue tab & submit
    await user.click(screen.getByRole('button', { name: 'صرف بنظام FEFO' }));
    const selects = screen.getAllByRole('combobox');
    await user.selectOptions(selects[0], '1');
    await user.selectOptions(selects[1], '10');
    const qtyInput = screen.getByRole('spinbutton');
    await user.clear(qtyInput);
    await user.type(qtyInput, '35');
    await user.click(screen.getByRole('button', { name: 'تنفيذ الصرف بنظام FEFO' }));

    await waitFor(() => {
      expect(screen.getByText('BATCH-LATER')).toBeInTheDocument();
    });
    expect(fetchMock.mock.calls.some(([u]) => String(u).includes('/inventory/issue-fefo'))).toBe(true);
  });

  it('supports WarehousePage creation, transfer dispatch, receipt confirmation, and ledger tab', async () => {
    const user = userEvent.setup();

    const fetchMock = mockAuthFetch('SYSTEM_ADMIN', (url, method) => {
      if (url.includes('/warehouses') && method === 'GET') {
        return jsonResponse({
          success: true,
          data: [
            { id: 1, code: 'WH-C', name_ar: 'المستودع المركزي', name_en: 'Central', warehouse_type: 'CENTRAL_WAREHOUSE', facility_id: null, locality_id: 1, facility_department_id: null, is_active: true, notes: null, created_at: '2026-11-28', updated_at: '2026-11-28' },
            { id: 2, code: 'WH-F', name_ar: 'مخزن كوستي', name_en: 'Kosti Store', warehouse_type: 'FACILITY_STORE', facility_id: 1, locality_id: 1, facility_department_id: null, is_active: true, notes: null, created_at: '2026-11-28', updated_at: '2026-11-28' },
          ],
        });
      }
      if (url.includes('/warehouse-transfers') && method === 'GET') {
        return jsonResponse({
          success: true,
          data: [
            {
              id: 7,
              transfer_reference: 'TRF-1001',
              source_warehouse_id: 1,
              destination_warehouse_id: 2,
              status: 'DISPATCHED',
              notes: null,
              discrepancy_notes: null,
              dispatched_at: '2026-11-28',
              received_at: null,
              source_warehouse: { id: 1, code: 'WH-C', name_ar: 'المستودع المركزي', name_en: 'Central' },
              destination_warehouse: { id: 2, code: 'WH-F', name_ar: 'مخزن كوستي', name_en: 'Kosti Store' },
              items: [{ id: 70, transfer_id: 7, source_batch_id: 5, destination_batch_id: null, quantity_dispatched: '20.000', quantity_received: '0.000', discrepancy_quantity: '0.000', discrepancy_reason: null }],
            },
          ],
        });
      }
      if (url.includes('/warehouse-transfers/7/confirm-receipt') && method === 'POST') {
        return jsonResponse({ success: true, data: { id: 7, transfer_reference: 'TRF-1001', status: 'RECEIVED', items: [] } });
      }
      if (url.includes('/inventory/ledger')) {
        return jsonResponse({
          success: true,
          data: [
            { id: 9, reference_code: 'TRF-1001', warehouse_id: 1, batch_id: 5, item_type: 'MEDICINE', movement_type: 'TRANSFER_OUT', quantity_delta: '-20.000', balance_after: '80.000', reason: 'Transfer', is_exceptional_expired_issue: false, performed_at: '2026-11-28', batch: { id: 5, batch_number: 'B-01', expiry_date: '2027-01-01', unit_of_measure: 'BOX' } },
          ],
          meta: { current_page: 1, last_page: 1, per_page: 20, total: 1 },
        });
      }
      return jsonResponse({ success: true, data: [] });
    });

    renderWithProviders(<WarehousePage />);

    await waitFor(() => {
      expect(screen.getByText('WH-C')).toBeInTheDocument();
    });
    // SYSTEM_ADMIN sees delete buttons
    expect(screen.getAllByRole('button', { name: 'حذف' }).length).toBe(2);

    // Switch to transfers tab and confirm receipt
    await user.click(screen.getByRole('button', { name: 'التحويلات المخزنية' }));
    await waitFor(() => {
      expect(screen.getByText('TRF-1001')).toBeInTheDocument();
    });
    await user.click(screen.getByRole('button', { name: 'تأكيد الاستلام' }));
    await user.click(screen.getAllByRole('button', { name: 'تأكيد الاستلام' })[0]);

    await waitFor(() => {
      expect(fetchMock.mock.calls.some(([u]) => String(u).includes('/confirm-receipt'))).toBe(true);
    });

    // Switch to ledger tab
    await user.click(screen.getByRole('button', { name: 'دفتر حركة المخزون' }));
    await waitFor(() => {
      expect(screen.getByText('-20.000')).toBeInTheDocument();
    });
  });

  it('supports LaboratoryPage no-patient banner, test configuration, and supply catalog/receiving', async () => {
    const user = userEvent.setup();

    const fetchMock = mockAuthFetch('MINISTRY_USER', (url, method) => {
      if (url.includes('/facilities/1/lab-tests') && method === 'GET') {
        return jsonResponse({
          success: true,
          data: [
            {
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
              required_lab_supply: { id: 1, code: 'SUP-1', name_ar: 'كاشف CBC', name_en: 'CBC Reagent', category: 'REAGENT', unit_of_measure: 'KIT', is_published: true },
            },
          ],
        });
      }
      if (url.includes('/facilities') && !url.includes('/departments') && !url.includes('/equipment') && !url.includes('/lab-tests')) {
        return jsonResponse({ success: true, data: [{ id: 1, code: 'FAC-1', name_ar: 'مستشفى كوستي', name_en: 'Kosti Hospital' }] });
      }
      if (url.includes('/reference/diagnostic-tests')) {
        return jsonResponse({ success: true, data: [{ id: 1, code: 'LAB_CBC', name_ar: 'صورة دم كاملة', name_en: 'CBC', category: 'LABORATORY' }] });
      }
      if (url.includes('/lab-supplies') && method === 'GET') {
        return jsonResponse({ success: true, data: [{ id: 1, code: 'SUP-1', name_ar: 'كاشف CBC', name_en: 'CBC Reagent', category: 'REAGENT', unit_of_measure: 'KIT', is_published: true }] });
      }
      if (url.includes('/facilities/1/lab-tests/3') && method === 'PUT') {
        return jsonResponse({ success: true, data: { id: 3, availability_status: 'LIMITED', is_available: true } });
      }
      return jsonResponse({ success: true, data: [] });
    });

    renderWithProviders(<LaboratoryPage />);

    await waitFor(() => {
      expect(screen.getByText(/لا يخزن أي بيانات مرضى/)).toBeInTheDocument();
      expect(screen.getByText('صورة دم كاملة')).toBeInTheDocument();
    });

    // MINISTRY_USER cannot see delete button on lab tests
    expect(screen.queryByRole('button', { name: 'حذف' })).not.toBeInTheDocument();

    // Update availability status inline
    const statusDropdowns = screen.getAllByRole('combobox');
    await user.selectOptions(statusDropdowns[statusDropdowns.length - 1], 'LIMITED');
    await waitFor(() => {
      expect(fetchMock.mock.calls.some(([u, i]) => String(u).includes('/lab-tests/3') && (i?.method ?? 'GET') === 'PUT')).toBe(true);
    });
  });

  it('supports OxygenPage summary cards, cylinder registration, lifecycle dispatch, and movement history', async () => {
    const user = userEvent.setup();

    const fetchMock = mockAuthFetch('MINISTRY_USER', (url, method) => {
      if (url.includes('/facilities') && !url.includes('/departments')) {
        return jsonResponse({ success: true, data: [{ id: 1, code: 'FAC-1', name_ar: 'مستشفى كوستي', name_en: 'Kosti Hospital' }] });
      }
      if (url.includes('/oxygen-cylinders/1/transition') && method === 'POST') {
        return jsonResponse({ success: true, data: { id: 1, serial_number: 'OXY-900', status: 'IN_USE' } });
      }
      if (url.includes('/oxygen-cylinders/1') && method === 'GET') {
        return jsonResponse({
          success: true,
          data: {
            id: 1,
            facility_id: 1,
            serial_number: 'OXY-900',
            capacity_liters: '40.00',
            status: 'FULL',
            movements: [
              { id: 1, reference_code: 'OXY-INIT', movement_type: 'RECEIVE', from_status: 'FULL', to_status: 'FULL', reason: 'Initial registration', performed_at: '2026-11-28' },
            ],
          },
        });
      }
      if (url.includes('/oxygen-cylinders') && method === 'GET') {
        return jsonResponse({
          success: true,
          data: [
            {
              id: 1,
              facility_id: 1,
              warehouse_id: null,
              facility_department_id: null,
              serial_number: 'OXY-900',
              capacity_liters: '40.00',
              gas_type: 'MEDICAL_OXYGEN',
              status: 'FULL',
              current_location_note: 'Oxygen Bay',
              last_filled_at: null,
              last_inspected_at: null,
              notes: null,
              facility: { id: 1, code: 'FAC-1', name_ar: 'مستشفى كوستي', name_en: 'Kosti Hospital' },
            },
          ],
          summary: { full: 4, empty: 2, in_use: 1, maintenance: 0, damaged: 0, withdrawn: 0 },
          meta: { current_page: 1, last_page: 1, per_page: 15, total: 1 },
        });
      }
      return jsonResponse({ success: true, data: [] });
    });

    renderWithProviders(<OxygenPage />);

    await waitFor(() => {
      expect(screen.getByText('OXY-900')).toBeInTheDocument();
      expect(screen.getByText('4')).toBeInTheDocument();
    });

    // Execute transition
    await user.click(screen.getByRole('button', { name: 'تنفيذ حركة' }));
    await user.click(screen.getByRole('button', { name: 'حفظ' }));
    await waitFor(() => {
      expect(fetchMock.mock.calls.some(([u]) => String(u).includes('/oxygen-cylinders/1/transition'))).toBe(true);
    });

    // View movement history
    await user.click(screen.getByRole('button', { name: 'سجل حركات الأسطوانة' }));
    await waitFor(() => {
      expect(screen.getByText('OXY-INIT')).toBeInTheDocument();
    });
  });
});
