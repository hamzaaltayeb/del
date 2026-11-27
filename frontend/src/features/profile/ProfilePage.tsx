import React from 'react';
import { useAuth } from '../../contexts/AuthContext';
import { useI18n } from '../../contexts/I18nContext';

export const ProfilePage: React.FC = () => {
  const { user } = useAuth();
  const { t, formatDateTime } = useI18n();

  if (!user) {
    return null;
  }

  const roleLabel =
    user.role === 'SYSTEM_ADMIN'
      ? t.dashboard.systemAdminRole
      : t.dashboard.ministryUserRole;

  return (
    <div>
      <h1 className="section-title">{t.profile.title}</h1>
      <p className="section-subtitle">{t.profile.subtitle}</p>

      <div className="card" style={{ marginBottom: '1rem' }}>
        <table className="detail-table">
          <tbody>
            <tr>
              <th>{t.profile.fullName}</th>
              <td>{user.full_name}</td>
            </tr>
            <tr>
              <th>{t.profile.email}</th>
              <td>{user.email}</td>
            </tr>
            <tr>
              <th>{t.profile.role}</th>
              <td>
                {roleLabel} ({user.role})
              </td>
            </tr>
            <tr>
              <th>{t.profile.accountStatus}</th>
              <td>
                <span className="badge badge-success">{t.dashboard.statusActive}</span>
              </td>
            </tr>
            <tr>
              <th>{t.profile.lastLogin}</th>
              <td>{formatDateTime(user.last_login_at)}</td>
            </tr>
            <tr>
              <th>{t.profile.createdAt}</th>
              <td>{formatDateTime(user.created_at)}</td>
            </tr>
          </tbody>
        </table>
      </div>

      <div className="alert alert-info">{t.profile.securityNote}</div>
    </div>
  );
};

export default ProfilePage;
