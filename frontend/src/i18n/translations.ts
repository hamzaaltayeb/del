export type Language = 'ar' | 'en';

export interface TranslationDictionary {
  app: {
    name: string;
    officialName: string;
    tagline: string;
    skipToContent: string;
    phaseBadge: string;
    languageLabel: string;
    switchToEnglish: string;
    switchToArabic: string;
  };
  nav: {
    home: string;
    facilities: string;
    dashboard: string;
    profile: string;
    login: string;
    logout: string;
  };
  home: {
    heroTitle: string;
    heroSubtitle: string;
    browseFacilitiesCta: string;
    ministryLoginCta: string;
    overviewTitle: string;
    overviewCards: {
      publicAccessTitle: string;
      publicAccessDesc: string;
      departmentsTitle: string;
      departmentsDesc: string;
      localitiesTitle: string;
      localitiesDesc: string;
      privacyTitle: string;
      privacyDesc: string;
    };
    referencePreviewTitle: string;
    referencePreviewSubtitle: string;
    localitiesTab: string;
    departmentsTab: string;
    provisionalBadge: string;
    loadingReference: string;
    referenceError: string;
  };
  facilities: {
    title: string;
    subtitle: string;
    phaseNoticeTitle: string;
    phaseNoticeBody: string;
    localitiesHeading: string;
    departmentsHeading: string;
    provisionalNote: string;
    noFakeRecordsNote: string;
  };
  login: {
    title: string;
    subtitle: string;
    emailLabel: string;
    emailPlaceholder: string;
    passwordLabel: string;
    passwordPlaceholder: string;
    submitButton: string;
    submitting: string;
    emailRequired: string;
    emailInvalid: string;
    passwordRequired: string;
    passwordMinLength: string;
    authFailed: string;
    roleNotice: string;
  };
  dashboard: {
    title: string;
    subtitle: string;
    welcomePrefix: string;
    roleLabel: string;
    systemAdminRole: string;
    ministryUserRole: string;
    statusActive: string;
    catalogSummaryTitle: string;
    localitiesCount: string;
    departmentsCount: string;
    indicatorsCount: string;
    testsCount: string;
    medicinesCount: string;
    phase1ScopeTitle: string;
    phase1ScopeDesc: string;
  };
  profile: {
    title: string;
    subtitle: string;
    fullName: string;
    email: string;
    role: string;
    accountStatus: string;
    lastLogin: string;
    createdAt: string;
    neverLoggedIn: string;
    securityNote: string;
  };
  common: {
    loading: string;
    errorTitle: string;
    retry: string;
    unexpectedError: string;
    footerText: string;
  };
}

export const translations: Record<Language, TranslationDictionary> = {
  ar: {
    app: {
      name: 'صحة النيل',
      officialName: 'نظام إدارة المنشآت الصحية بولاية النيل الأبيض',
      tagline: 'المنصة الرسمية لإدارة المنشآت الصحية والمعلومات الصحية العامة — ولاية النيل الأبيض، السودان',
      skipToContent: 'تخطى إلى المحتوى الرئيسي',
      phaseBadge: 'المرحلة الأولى — التأسيس الأساسي',
      languageLabel: 'اللغة',
      switchToEnglish: 'English',
      switchToArabic: 'العربية',
    },
    nav: {
      home: 'الرئيسية',
      facilities: 'دليل المنشآت',
      dashboard: 'لوحة التحكم',
      profile: 'الحساب الشخصي',
      login: 'دخول الوزارة',
      logout: 'تسجيل الخروج',
    },
    home: {
      heroTitle: 'نظام إدارة المنشآت الصحية بولاية النيل الأبيض',
      heroSubtitle:
        'منصة مركزية موحدة لوزارة الصحة بولاية النيل الأبيض والمواطنين، مصممة للعمل بكفاءة في بيئات الاتصال المحدود مع دعم كامل للغة العربية.',
      browseFacilitiesCta: 'استعراض دليل المنشآت المرجعي',
      ministryLoginCta: 'دخول مسؤولي الوزارة والنظام',
      overviewTitle: 'مرتكزات النظام الأساسية',
      overviewCards: {
        publicAccessTitle: 'وصول عام مباشر للمواطنين',
        publicAccessDesc: 'الصفحة الرئيسية ودليل المعلومات العامة متاحة للمواطنين دون الحاجة لتسجيل الدخول.',
        departmentsTitle: '١٥ قسماً مستشفياً معتمداً',
        departmentsDesc: 'تصنيف مرجعي ثابت للأقسام الطبية يشمل الطوارئ والأطفال والعمليات والأنف والأذن والحنجرة والجلدية وغيرها.',
        localitiesTitle: 'محليات ولاية النيل الأبيض',
        localitiesDesc: 'فهرس مرجعي يضم ٩ محليات مبدئية بانتظار الاعتماد الرسمي من وزارة الصحة.',
        privacyTitle: 'حماية البيانات والخصوصية',
        privacyDesc: 'لا يتضمن الإصدار الأول أي سجلات مرضى فردية؛ تبقى الكميات الداخلية والتقارير الإدارية محمية.',
      },
      referencePreviewTitle: 'الفهارس المرجعية المعتمدة',
      referencePreviewSubtitle: 'بيانات مرجعية عامة صادرة عن واجهة برمجة التطبيقات الرسمية',
      localitiesTab: 'المحليات (٩ مبدئية)',
      departmentsTab: 'الأقسام الـ ١٥',
      provisionalBadge: 'مبدئية',
      loadingReference: 'جاري تحميل الفهارس المرجعية...',
      referenceError: 'تعذر تحميل البيانات المرجعية من الخادم.',
    },
    facilities: {
      title: 'دليل المنشآت الصحية — الإطار المرجعي',
      subtitle: 'بوابة المواطنين للوصول إلى معلومات المنشآت الصحية المعتمدة بولاية النيل الأبيض.',
      phaseNoticeTitle: 'حالة المرحلة الأولى',
      phaseNoticeBody:
        'يقتصر النطاق الحالي على التأسيس الأساسي والفهارس المرجعية. سيتم تفعيل بيانات المستشفيات والمراكز الصحية المنشورة في المرحلة الثانية والمرحلة الخامسة.',
      localitiesHeading: 'المحليات المرجعية',
      departmentsHeading: 'الأقسام المستشفية المرجعية (١٥ قسماً)',
      provisionalNote: 'تظل أسماء ورموز المحليات بصفة مبدئية لحين الاعتماد الرسمي من وزارة الصحة.',
      noFakeRecordsNote: 'لا يتم عرض أي منشآت أو إحصاءات افتراضية.',
    },
    login: {
      title: 'تسجيل الدخول الإداري',
      subtitle: 'مخصص لحسابات مسؤولي النظام (SYSTEM_ADMIN) ومستخدمي وزارة الصحة (MINISTRY_USER) فقط.',
      emailLabel: 'البريد الإلكتروني',
      emailPlaceholder: 'name@health.gov.sd',
      passwordLabel: 'كلمة المرور',
      passwordPlaceholder: 'أدخل كلمة المرور',
      submitButton: 'تسجيل الدخول',
      submitting: 'جاري التحقق...',
      emailRequired: 'البريد الإلكتروني مطلوب.',
      emailInvalid: 'يرجى إدخال بريد إلكتروني صحيح.',
      passwordRequired: 'كلمة المرور مطلوبة.',
      passwordMinLength: 'يجب أن لا تقل كلمة المرور عن ١٢ حرفاً.',
      authFailed: 'بيانات الدخول غير صحيحة أو الحساب غير مفعل.',
      roleNotice: 'تنبيه: الكوادر الطبية (أطباء، صيادلة، ممرضون، فنيون) هم سجلات بيانات وليس لهم حسابات دخول.',
    },
    dashboard: {
      title: 'لوحة التحكم الإدارية',
      subtitle: 'بيئة الإدارة المعتمدة — المرحلة الأولى (التأسيس الأساسي)',
      welcomePrefix: 'مرحباً،',
      roleLabel: 'الصلاحية',
      systemAdminRole: 'مسؤول النظام',
      ministryUserRole: 'مستخدم وزارة الصحة',
      statusActive: 'نشط',
      catalogSummaryTitle: 'ملخص الفهارس المرجعية',
      localitiesCount: 'المحليات المرجعية',
      departmentsCount: 'الأقسام الثابتة',
      indicatorsCount: 'المؤشرات الإحصائية',
      testsCount: 'الفحوصات التشخيصية',
      medicinesCount: 'الأدوية المرجعية',
      phase1ScopeTitle: 'نطاق المرحلة الأولى',
      phase1ScopeDesc:
        'تؤكد هذه اللوحة جاهزية المصادقة عبر JWT HS256 وإدارة جلسات التحديث في MySQL وصلاحيات الأدوار وسجل التدقيق.',
    },
    profile: {
      title: 'بيانات الحساب الشخصي',
      subtitle: 'تفاصيل الحساب النشط من قاعدة البيانات الخلفية',
      fullName: 'الاسم الكامل',
      email: 'البريد الإلكتروني',
      role: 'الدور الوظيفي',
      accountStatus: 'حالة الحساب',
      lastLogin: 'آخر تسجيل دخول',
      createdAt: 'تاريخ الإنشاء',
      neverLoggedIn: 'لا يوجد سجل سابق',
      securityNote: 'يتم حفظ رمز الوصول القصير في الذاكرة فقط، ورمز التحديث في ملف تعريف ارتباط HttpOnly آمن.',
    },
    common: {
      loading: 'جاري التحميل...',
      errorTitle: 'حدث خطأ',
      retry: 'إعادة المحاولة',
      unexpectedError: 'حدث خطأ غير متوقع. يرجى المحاولة لاحقاً.',
      footerText: 'صحة النيل — وزارة الصحة بولاية النيل الأبيض، السودان',
    },
  },
  en: {
    app: {
      name: 'Nile Health',
      officialName: 'White Nile State Health Facilities Management System',
      tagline: 'Official health facilities management and public health information platform — White Nile State, Sudan',
      skipToContent: 'Skip to main content',
      phaseBadge: 'Phase 1 — Core Foundation',
      languageLabel: 'Language',
      switchToEnglish: 'English',
      switchToArabic: 'العربية',
    },
    nav: {
      home: 'Home',
      facilities: 'Facilities Directory',
      dashboard: 'Dashboard',
      profile: 'Profile',
      login: 'Ministry Login',
      logout: 'Sign Out',
    },
    home: {
      heroTitle: 'White Nile State Health Facilities Management System',
      heroSubtitle:
        'A centralized platform for the White Nile State Ministry of Health and public citizens, optimized for low-bandwidth environments with Arabic-first RTL support.',
      browseFacilitiesCta: 'Browse Reference Directory',
      ministryLoginCta: 'Ministry & Admin Login',
      overviewTitle: 'Core System Foundations',
      overviewCards: {
        publicAccessTitle: 'Public Citizen Access',
        publicAccessDesc: 'The homepage and approved public reference information are accessible without authentication.',
        departmentsTitle: '15 Mandatory Hospital Departments',
        departmentsDesc: 'Fixed canonical department catalog including Emergency, Pediatrics, Surgery, ENT, Dermatology, ICU, and more.',
        localitiesTitle: 'White Nile State Localities',
        localitiesDesc: 'Reference catalog of 9 provisional localities pending formal Ministry ratification.',
        privacyTitle: 'Data Privacy & Protection',
        privacyDesc: 'Version 1 contains no individual patient EMR records. Internal stock quantities and admin logs remain private.',
      },
      referencePreviewTitle: 'Approved Reference Catalogs',
      referencePreviewSubtitle: 'Public reference data served from the REST API',
      localitiesTab: 'Localities (9 Provisional)',
      departmentsTab: '15 Departments',
      provisionalBadge: 'Provisional',
      loadingReference: 'Loading reference catalogs...',
      referenceError: 'Unable to load reference data from the API server.',
    },
    facilities: {
      title: 'Health Facilities Directory — Reference Shell',
      subtitle: 'Public citizen portal for approved health facility information in White Nile State.',
      phaseNoticeTitle: 'Phase 1 Status',
      phaseNoticeBody:
        'Current scope covers the core foundation and reference catalogs only. Published hospital and health center records will be enabled in Phases 2 and 5.',
      localitiesHeading: 'Reference Localities',
      departmentsHeading: 'Reference Hospital Departments (15)',
      provisionalNote: 'Locality names and codes remain provisional pending formal Ministry ratification.',
      noFakeRecordsNote: 'No fake facilities or synthetic statistics are displayed.',
    },
    login: {
      title: 'Administrative Sign In',
      subtitle: 'Restricted to SYSTEM_ADMIN and MINISTRY_USER accounts only.',
      emailLabel: 'Email Address',
      emailPlaceholder: 'name@health.gov.sd',
      passwordLabel: 'Password',
      passwordPlaceholder: 'Enter your password',
      submitButton: 'Sign In',
      submitting: 'Verifying...',
      emailRequired: 'Email address is required.',
      emailInvalid: 'Please enter a valid email address.',
      passwordRequired: 'Password is required.',
      passwordMinLength: 'Password must be at least 12 characters.',
      authFailed: 'Invalid credentials or inactive account.',
      roleNotice: 'Note: Clinical staff (doctors, pharmacists, nurses, technicians) are database records, not login accounts.',
    },
    dashboard: {
      title: 'Administration Dashboard',
      subtitle: 'Authenticated Workspace — Phase 1 (Core Foundation)',
      welcomePrefix: 'Welcome,',
      roleLabel: 'Role',
      systemAdminRole: 'System Administrator',
      ministryUserRole: 'Ministry User',
      statusActive: 'Active',
      catalogSummaryTitle: 'Reference Catalogs Summary',
      localitiesCount: 'Reference Localities',
      departmentsCount: 'Fixed Departments',
      indicatorsCount: 'Statistical Indicators',
      testsCount: 'Diagnostic Tests',
      medicinesCount: 'Reference Medicines',
      phase1ScopeTitle: 'Phase 1 Scope',
      phase1ScopeDesc:
        'This shell verifies JWT HS256 authentication, MySQL refresh-session rotation, server-side RBAC, and append-only audit logging.',
    },
    profile: {
      title: 'Account Profile',
      subtitle: 'Active account details from the backend database',
      fullName: 'Full Name',
      email: 'Email Address',
      role: 'Role',
      accountStatus: 'Account Status',
      lastLogin: 'Last Login',
      createdAt: 'Created At',
      neverLoggedIn: 'No previous login recorded',
      securityNote: 'Access JWT is kept in memory only; the refresh token is stored in an HttpOnly cookie.',
    },
    common: {
      loading: 'Loading...',
      errorTitle: 'Error',
      retry: 'Retry',
      unexpectedError: 'An unexpected error occurred. Please try again.',
      footerText: 'Nile Health — White Nile State Ministry of Health, Sudan',
    },
  },
};
