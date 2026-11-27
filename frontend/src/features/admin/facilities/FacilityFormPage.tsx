import React, { useEffect, useState } from 'react';
import { Link, useNavigate, useParams } from 'react-router-dom';
import { useI18n } from '../../../contexts/I18nContext';
import {
  createFacility,
  FacilityPayload,
  fetchFacility,
  updateFacility,
} from '../../../services/facilityService';
import { fetchLocalities } from '../../../services/referenceService';
import {
  FacilityType,
  LocalityReference,
  OperationalStatus,
  OwnershipType,
} from '../../../types/api';

const FACILITY_TYPES: FacilityType[] = [
  'TEACHING_HOSPITAL',
  'GENERAL_HOSPITAL',
  'SPECIALTY_HOSPITAL',
  'RURAL_HOSPITAL',
  'HEALTH_CENTER',
  'PRIMARY_CARE_UNIT',
];

const OWNERSHIP_TYPES: OwnershipType[] = ['GOVERNMENT', 'MILITARY_POLICE', 'NGO', 'PRIVATE'];
const OPERATIONAL_STATUSES: OperationalStatus[] = ['ACTIVE', 'PARTIAL', 'SUSPENDED', 'CLOSED'];

export const FacilityFormPage: React.FC = () => {
  const { id } = useParams<{ id: string }>();
  const isEdit = Boolean(id);
  const navigate = useNavigate();
  const { t, language } = useI18n();

  const [localities, setLocalities] = useState<LocalityReference[]>([]);
  const [loading, setLoading] = useState<boolean>(true);
  const [saving, setSaving] = useState<boolean>(false);
  const [error, setError] = useState<string>('');

  const [form, setForm] = useState<FacilityPayload>({
    code: '',
    name_ar: '',
    name_en: '',
    facility_type: 'GENERAL_HOSPITAL',
    ownership_type: 'GOVERNMENT',
    locality_id: 0,
    address_ar: '',
    address_en: '',
    public_phone: '',
    internal_phone: '',
    internal_email: '',
    operational_status: 'ACTIVE',
    is_emergency_24_7: false,
    total_beds: 0,
    icu_beds: 0,
    notes: '',
  });

  useEffect(() => {
    let active = true;
    const load = async () => {
      setLoading(true);
      try {
        const locData = await fetchLocalities();
        if (!active) return;
        setLocalities(locData);

        if (isEdit && id) {
          const fac = await fetchFacility(Number(id));
          if (!active) return;
          setForm({
            code: fac.code,
            name_ar: fac.name_ar,
            name_en: fac.name_en,
            facility_type: fac.facility_type,
            ownership_type: fac.ownership_type,
            locality_id: fac.locality_id,
            address_ar: fac.address_ar ?? '',
            address_en: fac.address_en ?? '',
            public_phone: fac.public_phone ?? '',
            internal_phone: fac.internal_phone ?? '',
            internal_email: fac.internal_email ?? '',
            operational_status: fac.operational_status,
            is_emergency_24_7: fac.is_emergency_24_7,
            total_beds: fac.total_beds,
            icu_beds: fac.icu_beds,
            notes: fac.notes ?? '',
          });
        } else if (locData.length > 0) {
          setForm((prev) => ({ ...prev, locality_id: locData[0].id }));
        }
      } catch (err) {
        if (active) setError(err instanceof Error ? err.message : t.common.unexpectedError);
      } finally {
        if (active) setLoading(false);
      }
    };
    void load();
    return () => {
      active = false;
    };
  }, [id, isEdit, t.common.unexpectedError]);

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    setError('');

    const trimmedCode = form.code.trim();
    const trimmedNameAr = form.name_ar.trim();
    const trimmedNameEn = form.name_en.trim();

    if (!trimmedCode || !trimmedNameAr || !trimmedNameEn || !form.locality_id) {
      setError(t.facilities.validationRequiredFields);
      return;
    }

    if (!/^[A-Za-z0-9_-]+$/.test(trimmedCode)) {
      setError(t.facilities.validationCodeFormat);
      return;
    }

    if (form.icu_beds > form.total_beds) {
      setError(t.facilities.validationIcuExceedsTotal);
      return;
    }

    setSaving(true);
    try {
      const payload: FacilityPayload = {
        ...form,
        code: trimmedCode,
        name_ar: trimmedNameAr,
        name_en: trimmedNameEn,
        address_ar: form.address_ar || null,
        address_en: form.address_en || null,
        public_phone: form.public_phone || null,
        internal_phone: form.internal_phone || null,
        internal_email: form.internal_email || null,
        notes: form.notes || null,
      };
      if (isEdit && id) {
        await updateFacility(Number(id), payload);
        navigate(`/dashboard/facilities/${id}`);
      } else {
        const created = await createFacility(payload);
        navigate(`/dashboard/facilities/${created.id}`);
      }
    } catch (err) {
      setError(err instanceof Error ? err.message : t.common.unexpectedError);
    } finally {
      setSaving(false);
    }
  };

  if (loading) {
    return <div className="card">{t.common.loading}</div>;
  }

  return (
    <div>
      <div className="section-header-row">
        <h1 className="section-title" style={{ margin: 0 }}>
          {isEdit ? t.facilities.editFacility : t.facilities.newFacility}
        </h1>
        <Link className="btn btn-secondary btn-sm" to="/dashboard/facilities">
          {t.common.back}
        </Link>
      </div>

      {error && (
        <div className="alert alert-danger" role="alert">
          {error}
        </div>
      )}

      <form className="card" onSubmit={handleSubmit} noValidate>
        <div className="grid grid-2">
          <div className="form-group">
            <label className="form-label" htmlFor="fac-code">
              {t.facilities.code} *
            </label>
            <input
              id="fac-code"
              className="form-input"
              required
              value={form.code}
              onChange={(e) => setForm({ ...form, code: e.target.value })}
            />
          </div>

          <div className="form-group">
            <label className="form-label" htmlFor="fac-locality">
              {t.facilities.locality} *
            </label>
            <select
              id="fac-locality"
              className="form-select"
              required
              value={form.locality_id}
              onChange={(e) => setForm({ ...form, locality_id: Number(e.target.value) })}
            >
              {localities.map((loc) => (
                <option key={loc.id} value={loc.id}>
                  {language === 'ar' ? loc.name_ar : loc.name_en}
                </option>
              ))}
            </select>
          </div>

          <div className="form-group">
            <label className="form-label" htmlFor="fac-name-ar">
              {t.facilities.nameAr} *
            </label>
            <input
              id="fac-name-ar"
              className="form-input"
              required
              value={form.name_ar}
              onChange={(e) => setForm({ ...form, name_ar: e.target.value })}
            />
          </div>

          <div className="form-group">
            <label className="form-label" htmlFor="fac-name-en">
              {t.facilities.nameEn} *
            </label>
            <input
              id="fac-name-en"
              className="form-input"
              required
              value={form.name_en}
              onChange={(e) => setForm({ ...form, name_en: e.target.value })}
            />
          </div>

          <div className="form-group">
            <label className="form-label" htmlFor="fac-type">
              {t.facilities.facilityType} *
            </label>
            <select
              id="fac-type"
              className="form-select"
              value={form.facility_type}
              onChange={(e) => setForm({ ...form, facility_type: e.target.value as FacilityType })}
            >
              {FACILITY_TYPES.map((ft) => (
                <option key={ft} value={ft}>
                  {t.enums.facilityTypes[ft] ?? ft}
                </option>
              ))}
            </select>
          </div>

          <div className="form-group">
            <label className="form-label" htmlFor="fac-ownership">
              {t.facilities.ownershipType} *
            </label>
            <select
              id="fac-ownership"
              className="form-select"
              value={form.ownership_type}
              onChange={(e) =>
                setForm({ ...form, ownership_type: e.target.value as OwnershipType })
              }
            >
              {OWNERSHIP_TYPES.map((ot) => (
                <option key={ot} value={ot}>
                  {t.enums.ownershipTypes[ot] ?? ot}
                </option>
              ))}
            </select>
          </div>

          <div className="form-group">
            <label className="form-label" htmlFor="fac-op-status">
              {t.facilities.operationalStatus} *
            </label>
            <select
              id="fac-op-status"
              className="form-select"
              value={form.operational_status}
              onChange={(e) =>
                setForm({ ...form, operational_status: e.target.value as OperationalStatus })
              }
            >
              {OPERATIONAL_STATUSES.map((os) => (
                <option key={os} value={os}>
                  {t.enums.operationalStatuses[os] ?? os}
                </option>
              ))}
            </select>
          </div>

          <div className="form-group">
            <label className="form-label" htmlFor="fac-public-phone">
              {t.facilities.publicPhone}
            </label>
            <input
              id="fac-public-phone"
              className="form-input"
              value={form.public_phone ?? ''}
              onChange={(e) => setForm({ ...form, public_phone: e.target.value })}
            />
          </div>

          <div className="form-group">
            <label className="form-label" htmlFor="fac-internal-phone">
              {t.facilities.internalPhone}
            </label>
            <input
              id="fac-internal-phone"
              className="form-input"
              value={form.internal_phone ?? ''}
              onChange={(e) => setForm({ ...form, internal_phone: e.target.value })}
            />
          </div>

          <div className="form-group">
            <label className="form-label" htmlFor="fac-internal-email">
              {t.facilities.internalEmail}
            </label>
            <input
              id="fac-internal-email"
              type="email"
              className="form-input"
              value={form.internal_email ?? ''}
              onChange={(e) => setForm({ ...form, internal_email: e.target.value })}
            />
          </div>

          <div className="form-group">
            <label className="form-label" htmlFor="fac-total-beds">
              {t.facilities.beds}
            </label>
            <input
              id="fac-total-beds"
              type="number"
              min={0}
              className="form-input"
              value={form.total_beds}
              onChange={(e) => setForm({ ...form, total_beds: Number(e.target.value) })}
            />
          </div>

          <div className="form-group">
            <label className="form-label" htmlFor="fac-icu-beds">
              {t.facilities.icuBeds}
            </label>
            <input
              id="fac-icu-beds"
              type="number"
              min={0}
              className="form-input"
              value={form.icu_beds}
              onChange={(e) => setForm({ ...form, icu_beds: Number(e.target.value) })}
            />
          </div>

          <div className="form-group">
            <label className="form-label" htmlFor="fac-address-ar">
              {t.facilities.addressAr}
            </label>
            <input
              id="fac-address-ar"
              className="form-input"
              value={form.address_ar ?? ''}
              onChange={(e) => setForm({ ...form, address_ar: e.target.value })}
            />
          </div>

          <div className="form-group">
            <label className="form-label" htmlFor="fac-address-en">
              {t.facilities.addressEn}
            </label>
            <input
              id="fac-address-en"
              className="form-input"
              value={form.address_en ?? ''}
              onChange={(e) => setForm({ ...form, address_en: e.target.value })}
            />
          </div>
        </div>

        <div className="form-group">
          <label style={{ display: 'flex', alignItems: 'center', gap: '0.5rem', cursor: 'pointer' }}>
            <input
              type="checkbox"
              checked={form.is_emergency_24_7}
              onChange={(e) => setForm({ ...form, is_emergency_24_7: e.target.checked })}
            />
            <span>{t.facilities.emergency247}</span>
          </label>
        </div>

        <div className="form-group">
          <label className="form-label" htmlFor="fac-notes">
            {t.facilities.notes}
          </label>
          <textarea
            id="fac-notes"
            className="form-textarea"
            rows={3}
            value={form.notes ?? ''}
            onChange={(e) => setForm({ ...form, notes: e.target.value })}
          />
        </div>

        <div className="inline-actions">
          <button type="submit" className="btn btn-primary" disabled={saving}>
            {saving ? t.common.saving : t.common.save}
          </button>
          <Link className="btn btn-secondary" to="/dashboard/facilities">
            {t.common.cancel}
          </Link>
        </div>
      </form>
    </div>
  );
};

export default FacilityFormPage;
