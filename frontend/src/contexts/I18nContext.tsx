import React, { createContext, useCallback, useContext, useEffect, useState } from 'react';
import { Language, TranslationDictionary, translations } from '../i18n/translations';

interface I18nContextValue {
  language: Language;
  direction: 'rtl' | 'ltr';
  t: TranslationDictionary;
  setLanguage: (lang: Language) => void;
  toggleLanguage: () => void;
  formatNumber: (value: number) => string;
  formatDateTime: (isoString: string | null) => string;
}

const I18nContext = createContext<I18nContextValue | undefined>(undefined);

export const I18nProvider: React.FC<{ children: React.ReactNode }> = ({ children }) => {
  const [language, setLanguageState] = useState<Language>('ar');
  const direction: 'rtl' | 'ltr' = language === 'ar' ? 'rtl' : 'ltr';

  useEffect(() => {
    document.documentElement.lang = language;
    document.documentElement.dir = direction;
  }, [language, direction]);

  const setLanguage = useCallback((lang: Language) => {
    setLanguageState(lang);
  }, []);

  const toggleLanguage = useCallback(() => {
    setLanguageState((prev) => (prev === 'ar' ? 'en' : 'ar'));
  }, []);

  const formatNumber = useCallback(
    (value: number) => {
      return new Intl.NumberFormat(language === 'ar' ? 'ar-SD' : 'en-US').format(value);
    },
    [language]
  );

  const formatDateTime = useCallback(
    (isoString: string | null) => {
      if (!isoString) return translations[language].profile.neverLoggedIn;
      const date = new Date(isoString);
      if (Number.isNaN(date.getTime())) return isoString;
      return new Intl.DateTimeFormat(language === 'ar' ? 'ar-SD' : 'en-GB', {
        dateStyle: 'medium',
        timeStyle: 'short',
      }).format(date);
    },
    [language]
  );

  return (
    <I18nContext.Provider
      value={{
        language,
        direction,
        t: translations[language],
        setLanguage,
        toggleLanguage,
        formatNumber,
        formatDateTime,
      }}
    >
      {children}
    </I18nContext.Provider>
  );
};

export function useI18n(): I18nContextValue {
  const ctx = useContext(I18nContext);
  if (!ctx) {
    throw new Error('useI18n must be used within an I18nProvider');
  }
  return ctx;
}
