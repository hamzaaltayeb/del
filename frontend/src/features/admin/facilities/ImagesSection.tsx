import React, { useCallback, useEffect, useState } from 'react';
import { ProtectedImage } from '../../../components/ProtectedImage';
import { useAuth } from '../../../contexts/AuthContext';
import { useI18n } from '../../../contexts/I18nContext';
import {
  deleteFacilityImage,
  fetchFacilityImages,
  uploadFacilityImage,
} from '../../../services/facilityService';
import { FacilityImage, ImageType, ImageVisibility } from '../../../types/api';

const IMAGE_TYPES: ImageType[] = [
  'EXTERIOR',
  'DEPARTMENT',
  'EQUIPMENT',
  'DAMAGE_ASSESSMENT',
  'DOCUMENTATION',
  'OTHER',
];

interface Props {
  facilityId: number;
}

export const ImagesSection: React.FC<Props> = ({ facilityId }) => {
  const { t, language } = useI18n();
  const { user } = useAuth();
  const isAdmin = user?.role === 'SYSTEM_ADMIN';

  const [images, setImages] = useState<FacilityImage[]>([]);
  const [loading, setLoading] = useState<boolean>(true);
  const [uploading, setUploading] = useState<boolean>(false);
  const [error, setError] = useState<string>('');

  const [file, setFile] = useState<File | null>(null);
  const [visibility, setVisibility] = useState<ImageVisibility>('PRIVATE');
  const [imageType, setImageType] = useState<ImageType>('EXTERIOR');
  const [captionAr, setCaptionAr] = useState('');
  const [captionEn, setCaptionEn] = useState('');
  const [isPrimary, setIsPrimary] = useState(false);

  const load = useCallback(async () => {
    setLoading(true);
    setError('');
    try {
      const data = await fetchFacilityImages(facilityId);
      setImages(data);
    } catch (err) {
      setError(err instanceof Error ? err.message : t.common.unexpectedError);
    } finally {
      setLoading(false);
    }
  }, [facilityId, t.common.unexpectedError]);

  useEffect(() => {
    void load();
  }, [load]);

  const handleUpload = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!file) return;
    setUploading(true);
    setError('');
    try {
      await uploadFacilityImage(facilityId, {
        file,
        visibility,
        image_type: imageType,
        caption_ar: captionAr || undefined,
        caption_en: captionEn || undefined,
        is_primary: isPrimary,
      });
      setFile(null);
      setCaptionAr('');
      setCaptionEn('');
      setIsPrimary(false);
      await load();
    } catch (err) {
      setError(err instanceof Error ? err.message : t.common.unexpectedError);
    } finally {
      setUploading(false);
    }
  };

  const handleDelete = async (imageId: number) => {
    if (!window.confirm(t.common.confirmDelete)) return;
    try {
      await deleteFacilityImage(facilityId, imageId);
      await load();
    } catch (err) {
      setError(err instanceof Error ? err.message : t.common.unexpectedError);
    }
  };

  return (
    <section className="card">
      <h3>{t.images.title}</h3>
      {error && <div className="alert alert-danger">{error}</div>}

      <form
        onSubmit={handleUpload}
        style={{
          marginBottom: '1.25rem',
          padding: '1rem',
          backgroundColor: 'var(--color-bg)',
          borderRadius: 'var(--radius-sm)',
        }}
      >
        <div className="grid grid-2">
          <div className="form-group">
            <label className="form-label">{t.images.selectFile} *</label>
            <input
              type="file"
              accept="image/jpeg,image/png,image/webp"
              className="form-input"
              required
              onChange={(e) => setFile(e.target.files?.[0] ?? null)}
            />
          </div>
          <div className="form-group">
            <label className="form-label">{t.images.visibility}</label>
            <select
              className="form-select"
              value={visibility}
              onChange={(e) => setVisibility(e.target.value as ImageVisibility)}
            >
              <option value="PRIVATE">{t.images.privateVisibility}</option>
              <option value="PUBLIC">{t.images.publicVisibility}</option>
            </select>
          </div>
          <div className="form-group">
            <label className="form-label">{t.images.imageType}</label>
            <select
              className="form-select"
              value={imageType}
              onChange={(e) => setImageType(e.target.value as ImageType)}
            >
              {IMAGE_TYPES.map((it) => (
                <option key={it} value={it}>
                  {t.enums.imageTypes[it] ?? it}
                </option>
              ))}
            </select>
          </div>
          <div className="form-group">
            <label className="form-label">{t.images.captionAr}</label>
            <input
              className="form-input"
              value={captionAr}
              onChange={(e) => setCaptionAr(e.target.value)}
            />
          </div>
        </div>
        <div className="form-group">
          <label style={{ display: 'flex', alignItems: 'center', gap: '0.5rem', cursor: 'pointer' }}>
            <input
              type="checkbox"
              checked={isPrimary}
              onChange={(e) => setIsPrimary(e.target.checked)}
            />
            <span>{t.images.isPrimary}</span>
          </label>
        </div>
        <button type="submit" className="btn btn-primary btn-sm" disabled={uploading || !file}>
          {uploading ? t.common.loading : t.images.uploadImage}
        </button>
      </form>

      {loading ? (
        <div>{t.common.loading}</div>
      ) : images.length === 0 ? (
        <p>{t.common.noData}</p>
      ) : (
        <div className="grid grid-2">
          {images.map((img) => (
            <div key={img.id} className="card">
              <ProtectedImage
                facilityId={facilityId}
                imageId={img.id}
                alt={(language === 'ar' ? img.caption_ar : img.caption_en) || img.original_filename}
                loadingLabel={t.common.loading}
                errorLabel={t.images.loadError}
              />
              <div className="inline-actions" style={{ marginTop: '0.65rem' }}>
                <span className="badge badge-neutral">
                  {img.visibility === 'PUBLIC'
                    ? t.images.publicVisibility
                    : t.images.privateVisibility}
                </span>
                <span className="badge badge-neutral">
                  {t.enums.imageTypes[img.image_type] ?? img.image_type}
                </span>
                {img.is_primary && (
                  <span className="badge badge-success">{t.images.primaryBadge}</span>
                )}
              </div>
              {(img.caption_ar || img.caption_en) && (
                <p style={{ marginTop: '0.4rem', marginBottom: '0.4rem' }}>
                  {language === 'ar' ? img.caption_ar : img.caption_en}
                </p>
              )}
              {isAdmin && (
                <button
                  type="button"
                  className="btn btn-danger btn-sm"
                  style={{ marginTop: '0.5rem' }}
                  onClick={() => void handleDelete(img.id)}
                >
                  {t.common.delete}
                </button>
              )}
            </div>
          ))}
        </div>
      )}
    </section>
  );
};
