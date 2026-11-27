import { render, screen, waitFor } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { MemoryRouter } from 'react-router-dom';
import { beforeEach, describe, expect, it, vi } from 'vitest';
import { ErrorBoundary } from '../components/ErrorBoundary';
import { AuthProvider } from '../contexts/AuthContext';
import { I18nProvider } from '../contexts/I18nContext';
import { AppRoutes } from '../routes/AppRoutes';
import { clearInMemoryAuthTokens } from '../services/apiClient';

function renderAtRoute(initialRoute: string) {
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

const mockLocalities = [
  { id: 1, code: 'KOSTI', name_ar: 'كوستي', name_en: 'Kosti', is_provisional: true },
  { id: 2, code: 'RABAK', name_ar: 'ربك', name_en: 'Rabak', is_provisional: true },
];

const mockDepartments = [
  { id: 1, code: 'EMERGENCY_TRAUMA', name_ar: 'الطوارئ والإصابات', name_en: 'Emergency & Trauma', sort_order: 1 },
  { id: 7, code: 'ENT', name_ar: 'الأنف والأذن والحنجرة', name_en: 'ENT', sort_order: 7 },
  { id: 8, code: 'DERMATOLOGY', name_ar: 'الأمراض الجلدية', name_en: 'Dermatology', sort_order: 8 },
];

describe('Nile Health Phase 1 Frontend', () => {
  beforeEach(() => {
    clearInMemoryAuthTokens();
    localStorage.clear();
    sessionStorage.clear();
    vi.restoreAllMocks();
  });

  it('loads public homepage / without login in Arabic RTL by default and supports English LTR toggle', async () => {
    const fetchMock = vi.spyOn(globalThis, 'fetch').mockImplementation(async (input) => {
      const url = typeof input === 'string' ? input : input.toString();
      if (url.endsWith('/auth/refresh')) {
        return new Response(JSON.stringify({ success: false, data: null, error: { code: 'UNAUTHENTICATED', message: 'No session' } }), { status: 401 });
      }
      if (url.endsWith('/reference/localities')) {
        return new Response(JSON.stringify({ success: true, data: mockLocalities }), { status: 200 });
      }
      if (url.endsWith('/reference/departments')) {
        return new Response(JSON.stringify({ success: true, data: mockDepartments }), { status: 200 });
      }
      return new Response(JSON.stringify({ success: true, data: [] }), { status: 200 });
    });

    renderAtRoute('/');

    expect(document.documentElement.dir).toBe('rtl');
    expect(document.documentElement.lang).toBe('ar');

    await waitFor(() => {
      expect(
        screen.getByRole('heading', {
          level: 1,
          name: 'نظام إدارة المنشآت الصحية بولاية النيل الأبيض',
        })
      ).toBeInTheDocument();
    });
    await waitFor(() => {
      expect(screen.getByText('كوستي')).toBeInTheDocument();
    });

    const user = userEvent.setup();
    await user.click(screen.getByRole('button', { name: 'اللغة' }));

    expect(document.documentElement.dir).toBe('ltr');
    expect(document.documentElement.lang).toBe('en');
    expect(
      screen.getByRole('heading', {
        level: 1,
        name: 'White Nile State Health Facilities Management System',
      })
    ).toBeInTheDocument();
    expect(fetchMock).toHaveBeenCalled();
  });

  it('loads public /facilities directory shell without login', async () => {
    vi.spyOn(globalThis, 'fetch').mockImplementation(async (input) => {
      const url = typeof input === 'string' ? input : input.toString();
      if (url.endsWith('/auth/refresh')) {
        return new Response(JSON.stringify({ success: false, data: null }), { status: 401 });
      }
      if (url.endsWith('/reference/localities')) {
        return new Response(JSON.stringify({ success: true, data: mockLocalities }), { status: 200 });
      }
      if (url.endsWith('/reference/departments')) {
        return new Response(JSON.stringify({ success: true, data: mockDepartments }), { status: 200 });
      }
      return new Response(JSON.stringify({ success: true, data: [] }), { status: 200 });
    });

    renderAtRoute('/facilities');

    await waitFor(() => {
      expect(screen.getByText('الأنف والأذن والحنجرة')).toBeInTheDocument();
    });
    expect(screen.getByText('الأمراض الجلدية')).toBeInTheDocument();
  });

  it('redirects unauthenticated /dashboard access to /login before showing protected content', async () => {
    vi.spyOn(globalThis, 'fetch').mockResolvedValue(
      new Response(JSON.stringify({ success: false, data: null }), { status: 401 })
    );

    renderAtRoute('/dashboard');

    await waitFor(() => {
      expect(screen.getByText('تسجيل الدخول الإداري')).toBeInTheDocument();
    });
    expect(screen.queryByText('لوحة التحكم الإدارية')).not.toBeInTheDocument();
  });

  it('validates login form and authenticates without storing tokens in localStorage or sessionStorage', async () => {
    const fetchMock = vi.spyOn(globalThis, 'fetch').mockImplementation(async (input, init) => {
      const url = typeof input === 'string' ? input : input.toString();
      if (url.endsWith('/auth/refresh')) {
        return new Response(JSON.stringify({ success: false, data: null }), { status: 401 });
      }
      if (url.endsWith('/auth/login')) {
        expect(init?.credentials).toBe('include');
        return new Response(
          JSON.stringify({
            success: true,
            data: {
              access_token: 'header.payload.signature',
              token_type: 'Bearer',
              expires_in: 900,
              csrf_token: 'csrf-token-value',
              user: {
                id: 1,
                full_name: 'مدير النظام',
                email: 'admin@health.gov.sd',
                role: 'SYSTEM_ADMIN',
                is_active: true,
                last_login_at: null,
                created_at: '2026-11-25T20:00:00Z',
              },
            },
          }),
          { status: 200 }
        );
      }
      return new Response(JSON.stringify({ success: true, data: [] }), { status: 200 });
    });

    renderAtRoute('/login');

    await waitFor(() => {
      expect(screen.getByText('تسجيل الدخول الإداري')).toBeInTheDocument();
    });

    const user = userEvent.setup();
    await user.click(screen.getByRole('button', { name: 'تسجيل الدخول' }));

    expect(screen.getByText('البريد الإلكتروني مطلوب.')).toBeInTheDocument();
    expect(screen.getByText('كلمة المرور مطلوبة.')).toBeInTheDocument();

    await user.type(screen.getByLabelText('البريد الإلكتروني'), 'admin@health.gov.sd');
    await user.type(screen.getByLabelText('كلمة المرور'), 'short');
    await user.click(screen.getByRole('button', { name: 'تسجيل الدخول' }));

    expect(screen.getByText('يجب أن لا تقل كلمة المرور عن ١٢ حرفاً.')).toBeInTheDocument();

    await user.clear(screen.getByLabelText('كلمة المرور'));
    await user.type(screen.getByLabelText('كلمة المرور'), 'StrongMinistryPass#2026');
    await user.click(screen.getByRole('button', { name: 'تسجيل الدخول' }));

    await waitFor(() => {
      expect(screen.getByText('لوحة التحكم الإدارية')).toBeInTheDocument();
    });

    expect(localStorage.length).toBe(0);
    expect(sessionStorage.length).toBe(0);
    expect(fetchMock).toHaveBeenCalled();
  });
});
