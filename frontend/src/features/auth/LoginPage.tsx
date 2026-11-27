import React, { useState } from 'react';
import { Navigate, useLocation, useNavigate } from 'react-router-dom';
import { useAuth } from '../../contexts/AuthContext';
import { useI18n } from '../../contexts/I18nContext';
import { ApiClientError } from '../../services/apiClient';

interface FieldErrors {
  email?: string;
  password?: string;
}

export const LoginPage: React.FC = () => {
  const { t } = useI18n();
  const { isAuthenticated, login } = useAuth();
  const navigate = useNavigate();
  const location = useLocation();

  const [email, setEmail] = useState<string>('');
  const [password, setPassword] = useState<string>('');
  const [fieldErrors, setFieldErrors] = useState<FieldErrors>({});
  const [submitError, setSubmitError] = useState<string | null>(null);
  const [submitting, setSubmitting] = useState<boolean>(false);

  if (isAuthenticated) {
    const target = (location.state as { from?: string } | null)?.from ?? '/dashboard';
    return <Navigate to={target} replace />;
  }

  const validate = (): boolean => {
    const errors: FieldErrors = {};
    const trimmedEmail = email.trim();

    if (!trimmedEmail) {
      errors.email = t.login.emailRequired;
    } else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(trimmedEmail)) {
      errors.email = t.login.emailInvalid;
    }

    if (!password) {
      errors.password = t.login.passwordRequired;
    } else if (password.length < 12) {
      errors.password = t.login.passwordMinLength;
    }

    setFieldErrors(errors);
    return Object.keys(errors).length === 0;
  };

  const handleSubmit = async (event: React.FormEvent<HTMLFormElement>) => {
    event.preventDefault();
    setSubmitError(null);

    if (!validate()) {
      return;
    }

    setSubmitting(true);
    try {
      await login(email.trim(), password);
      const target = (location.state as { from?: string } | null)?.from ?? '/dashboard';
      navigate(target, { replace: true });
    } catch (err) {
      if (err instanceof ApiClientError) {
        setSubmitError(t.login.authFailed);
      } else {
        setSubmitError(t.common.unexpectedError);
      }
    } finally {
      setSubmitting(false);
    }
  };

  return (
    <div className="card form-card">
      <h1 className="section-title">{t.login.title}</h1>
      <p className="section-subtitle">{t.login.subtitle}</p>

      {submitError && (
        <div className="alert alert-danger" role="alert">
          {submitError}
        </div>
      )}

      <form onSubmit={handleSubmit} noValidate>
        <div className="form-group">
          <label className="form-label" htmlFor="login-email">
            {t.login.emailLabel}
          </label>
          <input
            id="login-email"
            type="email"
            className="form-input"
            autoComplete="username"
            placeholder={t.login.emailPlaceholder}
            value={email}
            onChange={(e) => setEmail(e.target.value)}
            aria-invalid={Boolean(fieldErrors.email)}
          />
          {fieldErrors.email && (
            <div className="field-error" role="alert">
              {fieldErrors.email}
            </div>
          )}
        </div>

        <div className="form-group">
          <label className="form-label" htmlFor="login-password">
            {t.login.passwordLabel}
          </label>
          <input
            id="login-password"
            type="password"
            className="form-input"
            autoComplete="current-password"
            placeholder={t.login.passwordPlaceholder}
            value={password}
            onChange={(e) => setPassword(e.target.value)}
            aria-invalid={Boolean(fieldErrors.password)}
          />
          {fieldErrors.password && (
            <div className="field-error" role="alert">
              {fieldErrors.password}
            </div>
          )}
        </div>

        <button type="submit" className="btn btn-primary" style={{ width: '100%' }} disabled={submitting}>
          {submitting ? t.login.submitting : t.login.submitButton}
        </button>
      </form>

      <div className="alert alert-info" style={{ marginTop: '1rem', marginBottom: 0 }}>
        {t.login.roleNotice}
      </div>
    </div>
  );
};

export default LoginPage;
