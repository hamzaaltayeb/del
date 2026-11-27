import React, { useEffect, useState } from 'react';
import { Link, useParams } from 'react-router-dom';
import { useI18n } from '../../contexts/I18nContext';
import { fetchPublicFacilityDetail } from '../../services/facilityService';
import { PublicFacilityDetail } from '../../types/api';

export const FacilityDetailPage: React.FC = () => {
  const { id } = useParams<{ id: string }>();
  const { t, language, formatNumber } = useI18n();
  const [facility, setFacility] = useState<PublicFacilityDetail | null>(null);
  const [loading, setLoading] = useState<boolean>(true);
  const [error, setError] = useState<boolean>(false);

  useEffect(() => {
    let active = true;
    const facilityId = Number(id);
    if (!facilityId) {
      setError(true);
      setLoading(false);
      return;
    }

    setLoading(true);
    setError(false);
    fetchPublicFacilityDetail(facilityId)
      .then((data) => {
        if (active) setFacility(data);
      })
      .catch(() => {
        if (active) setError(true);
      })
      .finally(() => {
        if (active) setLoading(false);
      });

    return () => {
      active = false;
    };
  }, [id]);

  if (loading) {
    return <div className="card">{t.common.loading}</div>;
  }

  if (error || !facility) {
    return (
      <div className="card">
        <div className="alert alert-warning">{t.common.unexpectedError}</div>
        <Link className="btn btn-secondary" to="/facilities">
          {t.facilities.backToDirectory}
        </Link>
      </div>
    );
  }

  return (
    <div>
      <div style={{ marginBottom: '1rem' }}>
        <Link className="btn btn-secondary btn-sm" to="/facilities">
          {t.facilities.backToDirectory}
        </Link>
      </div>

      <section className="card" style={{ marginBottom: '1.25rem' }}>
        <div className="section-header-row">
          <h1 className="section-title" style={{ margin: 0 }}>
            {language === 'ar' ? facility.name_ar : facility.name_en}
          </h1>
          <span className="badge badge-neutral">{facility.code}</span>
        </div>

        <table className="detail-table">
          <tbody>
            <tr>
              <th>{t.facilities.facilityType}</th>
              <td>{t.enums.facilityTypes[facility.facility_type] ?? facility.facility_type}</td>
            </tr>
            <tr>
              <th>{t.facilities.ownershipType}</th>
              <td>{t.enums.ownershipTypes[facility.ownership_type] ?? facility.ownership_type}</td>
            </tr>
            <tr>
              <th>{t.facilities.locality}</th>
              <td>
                {facility.locality
                  ? language === 'ar'
                    ? facility.locality.name_ar
                    : facility.locality.name_en
                  : '-'}
              </td>
            </tr>
            <tr>
              <th>{t.facilities.operationalStatus}</th>
              <td>
                {t.enums.operationalStatuses[facility.operational_status] ??
                  facility.operational_status}
              </td>
            </tr>
            <tr>
              <th>{t.facilities.emergency247}</th>
              <td>{facility.is_emergency_24_7 ? t.common.yes : t.common.no}</td>
            </tr>
            <tr>
              <th>{t.facilities.beds}</th>
              <td>
                {formatNumber(facility.total_beds)} ({t.facilities.icuBeds}:{' '}
                {formatNumber(facility.icu_beds)})
              </td>
            </tr>
            <tr>
              <th>{t.facilities.publicPhone}</th>
              <td>{facility.public_phone || '-'}</td>
            </tr>
            <tr>
              <th>{language === 'ar' ? t.facilities.addressAr : t.facilities.addressEn}</th>
              <td>{(language === 'ar' ? facility.address_ar : facility.address_en) || '-'}</td>
            </tr>
          </tbody>
        </table>
      </section>

      <div className="grid grid-2" style={{ alignItems: 'start' }}>
        <section className="card">
          <h3>{t.facilities.departmentsListHeading}</h3>
          {facility.departments.length === 0 ? (
            <p>{t.facilities.noDepartments}</p>
          ) : (
            <ul className="data-list">
              {facility.departments.map((dept) => (
                <li key={dept.id} className="data-list-item">
                  <div>
                    <strong>{language === 'ar' ? dept.name_ar : dept.name_en}</strong>
                    {dept.service_hours && (
                      <div style={{ fontSize: '0.82rem', color: 'var(--color-text-muted)' }}>
                        {dept.service_hours}
                      </div>
                    )}
                  </div>
                  <span className="badge badge-neutral">
                    {t.enums.departmentStatuses[dept.operational_status] ?? dept.operational_status}
                  </span>
                </li>
              ))}
            </ul>
          )}
        </section>

        <section className="card">
          <h3>{t.facilities.imagesHeading}</h3>
          {facility.images.length === 0 ? (
            <p>{t.facilities.noImages}</p>
          ) : (
            <div className="grid" style={{ gap: '0.85rem' }}>
              {facility.images.map((img) => (
                <figure key={img.id} style={{ margin: 0 }}>
                  <img
                    src={img.file_url}
                    alt={(language === 'ar' ? img.caption_ar : img.caption_en) || facility.name_ar}
                    className="facility-img-preview"
                    loading="lazy"
                  />
                  {(img.caption_ar || img.caption_en) && (
                    <figcaption style={{ fontSize: '0.85rem', marginTop: '0.35rem' }}>
                      {language === 'ar' ? img.caption_ar : img.caption_en}
                    </figcaption>
                  )}
                </figure>
              ))}
            </div>
          )}
        </section>
      </div>
    </div>
  );
};

export default FacilityDetailPage;
