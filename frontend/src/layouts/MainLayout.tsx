import React from 'react';
import { NavLink, Outlet, useNavigate } from 'react-router-dom';
import { useAuth } from '../contexts/AuthContext';
import { useI18n } from '../contexts/I18nContext';

export const MainLayout: React.FC = () => {
  const { t, language, toggleLanguage } = useI18n();
  const { isAuthenticated, logout } = useAuth();
  const navigate = useNavigate();

  const handleLogout = async () => {
    await logout();
    navigate('/', { replace: true });
  };

  return (
    <div className="app-shell">
      <a className="skip-link" href="#main-content">
        {t.app.skipToContent}
      </a>

      <header className="site-header">
        <div className="header-inner">
          <NavLink className="brand" to="/">
            <span className="brand-mark" aria-hidden="true">
              NH
            </span>
            <span className="brand-text">
              <span className="brand-title">{t.app.name}</span>
              <span className="brand-subtitle">{t.app.officialName}</span>
            </span>
          </NavLink>

          <nav className="nav-group" aria-label="Main navigation">
            <NavLink to="/" end className={({ isActive }) => `nav-link${isActive ? ' active' : ''}`}>
              {t.nav.home}
            </NavLink>
            <NavLink
              to="/facilities"
              className={({ isActive }) => `nav-link${isActive ? ' active' : ''}`}
            >
              {t.nav.facilities}
            </NavLink>

            {isAuthenticated ? (
              <>
                <NavLink
                  to="/dashboard"
                  end
                  className={({ isActive }) => `nav-link${isActive ? ' active' : ''}`}
                >
                  {t.nav.dashboard}
                </NavLink>
                <NavLink
                  to="/dashboard/facilities"
                  className={({ isActive }) => `nav-link${isActive ? ' active' : ''}`}
                >
                  {t.nav.facilitiesManagement}
                </NavLink>
                <NavLink
                  to="/dashboard/staff"
                  className={({ isActive }) => `nav-link${isActive ? ' active' : ''}`}
                >
                  {t.nav.staff}
                </NavLink>
                <NavLink
                  to="/dashboard/assignments"
                  className={({ isActive }) => `nav-link${isActive ? ' active' : ''}`}
                >
                  {t.nav.assignments}
                </NavLink>
                <NavLink
                  to="/dashboard/pharmacy"
                  className={({ isActive }) => `nav-link${isActive ? ' active' : ''}`}
                >
                  {t.nav.pharmacy}
                </NavLink>
                <NavLink
                  to="/dashboard/warehouses"
                  className={({ isActive }) => `nav-link${isActive ? ' active' : ''}`}
                >
                  {t.nav.warehouses}
                </NavLink>
                <NavLink
                  to="/dashboard/laboratory"
                  className={({ isActive }) => `nav-link${isActive ? ' active' : ''}`}
                >
                  {t.nav.laboratory}
                </NavLink>
                <NavLink
                  to="/dashboard/oxygen"
                  className={({ isActive }) => `nav-link${isActive ? ' active' : ''}`}
                >
                  {t.nav.oxygen}
                </NavLink>
                <NavLink
                  to="/profile"
                  className={({ isActive }) => `nav-link${isActive ? ' active' : ''}`}
                >
                  {t.nav.profile}
                </NavLink>
                <button type="button" className="btn btn-secondary" onClick={handleLogout}>
                  {t.nav.logout}
                </button>
              </>
            ) : (
              <NavLink
                to="/login"
                className={({ isActive }) => `nav-link${isActive ? ' active' : ''}`}
              >
                {t.nav.login}
              </NavLink>
            )}

            <button
              type="button"
              className="btn btn-lang"
              onClick={toggleLanguage}
              aria-label={t.app.languageLabel}
            >
              {language === 'ar' ? t.app.switchToEnglish : t.app.switchToArabic}
            </button>
          </nav>
        </div>
      </header>

      <main id="main-content" className="main-content">
        <Outlet />
      </main>

      <footer className="site-footer">{t.common.footerText}</footer>
    </div>
  );
};
