import React, { useEffect, useState } from 'react';
import { fetchFacilityImageBlob } from '../services/facilityService';

interface ProtectedImageProps {
  facilityId: number;
  imageId: number;
  alt: string;
  loadingLabel: string;
  errorLabel: string;
  className?: string;
}

export const ProtectedImage: React.FC<ProtectedImageProps> = ({
  facilityId,
  imageId,
  alt,
  loadingLabel,
  errorLabel,
  className = 'facility-img-preview',
}) => {
  const [objectUrl, setObjectUrl] = useState<string | null>(null);
  const [failed, setFailed] = useState(false);

  useEffect(() => {
    let active = true;
    let createdUrl: string | null = null;
    setObjectUrl(null);
    setFailed(false);

    fetchFacilityImageBlob(facilityId, imageId)
      .then((blob) => {
        if (!active) return;
        createdUrl = URL.createObjectURL(blob);
        setObjectUrl(createdUrl);
      })
      .catch(() => {
        if (active) setFailed(true);
      });

    return () => {
      active = false;
      if (createdUrl) {
        URL.revokeObjectURL(createdUrl);
      }
    };
  }, [facilityId, imageId]);

  if (failed) {
    return <div className="img-placeholder">{errorLabel}</div>;
  }

  if (!objectUrl) {
    return <div className="img-placeholder">{loadingLabel}</div>;
  }

  return <img src={objectUrl} alt={alt} className={className} loading="lazy" />;
};
