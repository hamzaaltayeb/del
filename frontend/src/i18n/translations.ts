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
    facilitiesManagement: string;
    staff: string;
    assignments: string;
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
    searchPlaceholder: string;
    allLocalities: string;
    allTypes: string;
    allStatuses: string;
    allPublicationStatuses: string;
    emergency247: string;
    beds: string;
    icuBeds: string;
    activeDepartments: string;
    viewDetails: string;
    backToDirectory: string;
    noFacilities: string;
    imagesHeading: string;
    departmentsListHeading: string;
    noDepartments: string;
    noImages: string;
    manageTitle: string;
    manageSubtitle: string;
    newFacility: string;
    editFacility: string;
    publish: string;
    archive: string;
    archiveReasonPrompt: string;
    code: string;
    nameAr: string;
    nameEn: string;
    facilityType: string;
    ownershipType: string;
    locality: string;
    operationalStatus: string;
    publicationStatus: string;
    publicPhone: string;
    internalPhone: string;
    internalEmail: string;
    addressAr: string;
    addressEn: string;
    notes: string;
    tabs: {
      overview: string;
      departments: string;
      equipment: string;
      images: string;
      needs: string;
    };
    addDepartment: string;
    selectDepartment: string;
    bedCapacity: string;
    serviceHours: string;
    publicVisible: string;
    validationRequiredFields: string;
    validationCodeFormat: string;
    validationIcuExceedsTotal: string;
  };
  staff: {
    title: string;
    subtitle: string;
    newStaff: string;
    editStaff: string;
    employeeCode: string;
    fullNameAr: string;
    fullNameEn: string;
    cadreCategory: string;
    specializationAr: string;
    specializationEn: string;
    licenseNumber: string;
    employmentType: string;
    employmentStatus: string;
    primaryFacility: string;
    privatePhone: string;
    privateEmail: string;
    nationalIdMasked: string;
    notes: string;
    noStaffNote: string;
    assignmentsTitle: string;
    assignmentsSubtitle: string;
    newAssignment: string;
    endAssignment: string;
    assignmentRoleAr: string;
    assignmentRoleEn: string;
    startDate: string;
    endDate: string;
    status: string;
    departmentOptional: string;
    currentOnly: string;
    validationRequiredFields: string;
    validationCodeFormat: string;
    validationEmailFormat: string;
  };
  equipment: {
    title: string;
    addEquipment: string;
    editEquipment: string;
    assetCode: string;
    nameAr: string;
    nameEn: string;
    category: string;
    quantityTotal: string;
    quantityFunctional: string;
    conditionStatus: string;
    manufacturer: string;
    lastInspectedAt: string;
    departmentOptional: string;
    functionalExceedsTotal: string;
    validationNameRequired: string;
    validationQuantitiesMin: string;
    validationAssetCodeFormat: string;
  };
  needs: {
    title: string;
    addNeed: string;
    editNeed: string;
    category: string;
    titleAr: string;
    titleEn: string;
    description: string;
    priority: string;
    requestedQuantity: string;
    unitLabel: string;
    status: string;
    reportedDate: string;
    targetDate: string;
    internalNotes: string;
    validationRequiredFields: string;
    validationQuantityMin: string;
    validationTargetBeforeReported: string;
  };
  images: {
    title: string;
    uploadImage: string;
    visibility: string;
    imageType: string;
    captionAr: string;
    captionEn: string;
    isPrimary: string;
    selectFile: string;
    publicVisibility: string;
    privateVisibility: string;
    primaryBadge: string;
    loadError: string;
  };
  enums: {
    facilityTypes: Record<string, string>;
    ownershipTypes: Record<string, string>;
    operationalStatuses: Record<string, string>;
    publicationStatuses: Record<string, string>;
    departmentStatuses: Record<string, string>;
    cadreCategories: Record<string, string>;
    employmentTypes: Record<string, string>;
    employmentStatuses: Record<string, string>;
    assignmentStatuses: Record<string, string>;
    equipmentCategories: Record<string, string>;
    equipmentConditions: Record<string, string>;
    needCategories: Record<string, string>;
    needPriorities: Record<string, string>;
    needStatuses: Record<string, string>;
    imageTypes: Record<string, string>;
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
    totalLabel: string;
    previousPage: string;
    nextPage: string;
    pageOf: string;
    paginationLabel: string;
    search: string;
    all: string;
    save: string;
    saving: string;
    savedSuccess: string;
    cancel: string;
    create: string;
    edit: string;
    delete: string;
    actions: string;
    noData: string;
    confirmDelete: string;
    back: string;
    yes: string;
    no: string;
  };
}

export const translations: Record<Language, TranslationDictionary> = {
  ar: {
    app: {
      name: 'صحة النيل',
      officialName: 'نظام إدارة المنشآت الصحية بولاية النيل الأبيض',
      tagline: 'المنصة الرسمية لإدارة المنشآت الصحية والمعلومات الصحية العامة — ولاية النيل الأبيض، السودان',
      skipToContent: 'تخطى إلى المحتوى الرئيسي',
      phaseBadge: 'المرحلة الثانية — إدارة المنشآت والكوادر والمعدات والاحتياجات',
      languageLabel: 'اللغة',
      switchToEnglish: 'English',
      switchToArabic: 'العربية',
    },
    nav: {
      home: 'الرئيسية',
      facilities: 'دليل المنشآت',
      facilitiesManagement: 'إدارة المنشآت',
      staff: 'الكوادر الصحية',
      assignments: 'التكليفات',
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
        privacyDesc: 'لا يتضمن النظام أي سجلات مرضى فردية؛ تبقى الكميات الداخلية والبيانات الخاصة محمية.',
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
      title: 'دليل المنشآت الصحية بولاية النيل الأبيض',
      subtitle: 'بوابة المواطنين للوصول إلى معلومات المنشآت الصحية المعتمدة والمنشورة في ولاية النيل الأبيض.',
      phaseNoticeTitle: 'البيانات المنشورة',
      phaseNoticeBody:
        'تُعرض هنا المنشآت الصحية المعتمدة والمنشورة فقط، مع الفهارس المرجعية للمحليات والأقسام المستشفية الـ ١٥.',
      localitiesHeading: 'المحليات المرجعية',
      departmentsHeading: 'الأقسام المستشفية المرجعية (١٥ قسماً)',
      provisionalNote: 'تظل أسماء ورموز المحليات بصفة مبدئية لحين الاعتماد الرسمي من وزارة الصحة.',
      noFakeRecordsNote: 'لا يتم عرض أي منشآت أو إحصاءات افتراضية.',
      searchPlaceholder: 'ابحث بالاسم أو الرمز...',
      allLocalities: 'جميع المحليات',
      allTypes: 'جميع أنواع المنشآت',
      allStatuses: 'جميع الحالات التشغيلية',
      allPublicationStatuses: 'جميع حالات النشر',
      emergency247: 'طوارئ ٢٤/٧',
      beds: 'إجمالي الأسرّة',
      icuBeds: 'أسرّة العناية المكثفة',
      activeDepartments: 'الأقسام النشطة',
      viewDetails: 'عرض التفاصيل',
      backToDirectory: 'العودة إلى دليل المنشآت',
      noFacilities: 'لا توجد منشآت منشورة مطابقة لمعايير البحث.',
      imagesHeading: 'صور المنشأة العامة',
      departmentsListHeading: 'الأقسام العاملة في المنشأة',
      noDepartments: 'لا توجد أقسام مسجلة حالياً.',
      noImages: 'لا توجد صور متاحة.',
      manageTitle: 'إدارة المنشآت الصحية',
      manageSubtitle: 'إنشاء وتحديث ونشر وأرشفة المنشآت الصحية ومواردها',
      newFacility: 'إضافة منشأة جديدة',
      editFacility: 'تعديل بيانات المنشأة',
      publish: 'نشر للجمهور',
      archive: 'أرشفة',
      archiveReasonPrompt: 'أدخل سبب الأرشفة (اختياري):',
      code: 'الرمز التعريفي',
      nameAr: 'الاسم بالعربية',
      nameEn: 'الاسم بالإنجليزية',
      facilityType: 'نوع المنشأة',
      ownershipType: 'جهة التبعية / الملكية',
      locality: 'المحلية',
      operationalStatus: 'الحالة التشغيلية',
      publicationStatus: 'حالة النشر',
      publicPhone: 'الهاتف العام',
      internalPhone: 'الهاتف الداخلي',
      internalEmail: 'البريد الداخلي',
      addressAr: 'العنوان بالعربية',
      addressEn: 'العنوان بالإنجليزية',
      notes: 'ملاحظات',
      tabs: {
        overview: 'نظرة عامة',
        departments: 'الأقسام',
        equipment: 'المعدات والأجهزة',
        images: 'الصور',
        needs: 'الاحتياجات',
      },
      addDepartment: 'تفعيل قسم بالمنشأة',
      selectDepartment: 'اختر القسم من القائمة المرجعية',
      bedCapacity: 'سعة الأسرّة',
      serviceHours: 'ساعات العمل',
      publicVisible: 'ظاهر للجمهور',
      validationRequiredFields: 'يرجى تعبئة الرمز والاسم بالعربية والاسم بالإنجليزية والمحلية.',
      validationCodeFormat: 'الرمز يجب أن يحتوي على أحرف إنجليزية أو أرقام أو (-) أو (_) فقط.',
      validationIcuExceedsTotal: 'أسرّة العناية المكثفة لا يمكن أن تتجاوز إجمالي الأسرّة.',
    },
    staff: {
      title: 'إدارة الكوادر الصحية',
      subtitle: 'سجلات الأطباء والصيادلة والممرضين والفنيين (سجلات بيانات بدون حسابات دخول)',
      newStaff: 'إضافة كادر جديد',
      editStaff: 'تعديل بيانات الكادر',
      employeeCode: 'الرمز الوظيفي',
      fullNameAr: 'الاسم الكامل بالعربية',
      fullNameEn: 'الاسم الكامل بالإنجليزية',
      cadreCategory: 'الفئة الوظيفية',
      specializationAr: 'التخصص بالعربية',
      specializationEn: 'التخصص بالإنجليزية',
      licenseNumber: 'رقم الترخيص المهني',
      employmentType: 'نوع التعاقد',
      employmentStatus: 'الحالة الوظيفية',
      primaryFacility: 'المنشأة الأساسية',
      privatePhone: 'الهاتف الخاص (سري)',
      privateEmail: 'البريد الخاص (سري)',
      nationalIdMasked: 'الرقم الوطني (مُقنّع)',
      notes: 'ملاحظات',
      noStaffNote: 'تنبيه: الكوادر الصحية لا تملك حسابات تسجيل دخول للنظام.',
      assignmentsTitle: 'تكليفات الكوادر الصحية',
      assignmentsSubtitle: 'إدارة توزيع الكوادر على المنشآت والأقسام مع حفظ السجل التاريخي',
      newAssignment: 'تكليف جديد',
      endAssignment: 'إنهاء التكليف',
      assignmentRoleAr: 'المسمى / الدور في التكليف',
      assignmentRoleEn: 'الدور بالإنجليزية',
      startDate: 'تاريخ البدء',
      endDate: 'تاريخ الانتهاء',
      status: 'حالة التكليف',
      departmentOptional: 'القسم (اختياري)',
      currentOnly: 'التكليفات الحالية فقط',
      validationRequiredFields: 'يرجى إدخال الرمز الوظيفي والاسم الكامل بالعربية.',
      validationCodeFormat: 'الرمز الوظيفي يجب أن يحتوي على أحرف إنجليزية أو أرقام أو (-) أو (_) فقط.',
      validationEmailFormat: 'يرجى إدخال بريد إلكتروني صحيح.',
    },
    equipment: {
      title: 'المعدات والأجهزة الطبية',
      addEquipment: 'إضافة جهاز / معدة',
      editEquipment: 'تعديل بيانات الجهاز',
      assetCode: 'رمز الأصل',
      nameAr: 'اسم الجهاز بالعربية',
      nameEn: 'اسم الجهاز بالإنجليزية',
      category: 'التصنيف',
      quantityTotal: 'الكمية الإجمالية',
      quantityFunctional: 'الكمية الصالحة للعمل',
      conditionStatus: 'الحالة الفنية',
      manufacturer: 'الشركة المصنعة',
      lastInspectedAt: 'تاريخ آخر فحص',
      departmentOptional: 'القسم (اختياري)',
      functionalExceedsTotal: 'الكمية الصالحة للعمل لا يمكن أن تتجاوز الكمية الإجمالية.',
      validationNameRequired: 'يرجى إدخال اسم الجهاز بالعربية.',
      validationQuantitiesMin: 'الكمية الإجمالية يجب أن لا تقل عن ١ والصالحة للعمل عن ٠.',
      validationAssetCodeFormat: 'رمز الأصل يجب أن يحتوي على أحرف إنجليزية أو أرقام أو (-) أو (_) فقط.',
    },
    needs: {
      title: 'احتياجات المنشأة',
      addNeed: 'تسجيل احتياج جديد',
      editNeed: 'تعديل بيانات الاحتياج',
      category: 'تصنيف الاحتياج',
      titleAr: 'عنوان الاحتياج بالعربية',
      titleEn: 'عنوان الاحتياج بالإنجليزية',
      description: 'الوصف التفصيلي',
      priority: 'الأولوية',
      requestedQuantity: 'الكمية المطلوبة',
      unitLabel: 'وحدة القياس',
      status: 'الحالة',
      reportedDate: 'تاريخ الرفع',
      targetDate: 'التاريخ المستهدف',
      internalNotes: 'ملاحظات داخلية',
      validationRequiredFields: 'يرجى إدخال عنوان الاحتياج بالعربية والوصف وتاريخ الرفع.',
      validationQuantityMin: 'الكمية المطلوبة يجب أن لا تقل عن ١.',
      validationTargetBeforeReported: 'التاريخ المستهدف لا يمكن أن يسبق تاريخ الرفع.',
    },
    images: {
      title: 'صور المنشأة',
      uploadImage: 'رفع صورة جديدة',
      visibility: 'مستوى الظهور',
      imageType: 'نوع الصورة',
      captionAr: 'التعليق بالعربية',
      captionEn: 'التعليق بالإنجليزية',
      isPrimary: 'صورة رئيسية',
      selectFile: 'ملف الصورة (JPEG / PNG / WebP — بحد أقصى ٢ ميجابايت)',
      publicVisibility: 'عامة (تظهر للمواطنين)',
      privateVisibility: 'خاصة (لإدارة الوزارة فقط)',
      primaryBadge: 'رئيسية',
      loadError: 'تعذر تحميل الصورة',
    },
    enums: {
      facilityTypes: {
        TEACHING_HOSPITAL: 'مستشفى تعليمي',
        GENERAL_HOSPITAL: 'مستشفى عام',
        SPECIALTY_HOSPITAL: 'مستشفى تخصصي',
        RURAL_HOSPITAL: 'مستشفى ريفي',
        HEALTH_CENTER: 'مركز صحي',
        PRIMARY_CARE_UNIT: 'وحدة رعاية أولية',
      },
      ownershipTypes: {
        GOVERNMENT: 'حكومي',
        MILITARY_POLICE: 'عسكري / شرطة',
        NGO: 'منظمة غير حكومية',
        PRIVATE: 'خاص',
      },
      operationalStatuses: {
        ACTIVE: 'يعمل',
        PARTIAL: 'يعمل جزئياً',
        SUSPENDED: 'متوقف مؤقتاً',
        CLOSED: 'مغلق',
      },
      publicationStatuses: {
        DRAFT: 'مسودة',
        PUBLISHED: 'منشور',
        ARCHIVED: 'مؤرشف',
      },
      departmentStatuses: {
        OPERATIONAL: 'يعمل',
        LIMITED: 'محدود',
        SUSPENDED: 'متوقف',
      },
      cadreCategories: {
        PHYSICIAN: 'طبيب عام',
        SPECIALIST: 'طبيب اختصاصي',
        PHARMACIST: 'صيدلي',
        NURSE: 'ممرض / ممرضة',
        MIDWIFE: 'قابلة',
        LAB_TECHNICIAN: 'فني مختبر',
        RADIOLOGY_TECHNICIAN: 'فني أشعة',
        ANESTHESIA_TECHNICIAN: 'فني تخدير',
        ADMIN_SUPPORT: 'دعم إداري',
        OTHER: 'أخرى',
      },
      employmentTypes: {
        PERMANENT: 'دائم',
        CONTRACT: 'متعاقد',
        SECONDED: 'منتدب',
        VOLUNTEER: 'متطوع',
      },
      employmentStatuses: {
        ACTIVE: 'نشط',
        ON_LEAVE: 'في إجازة',
        SUSPENDED: 'موقوف',
        ARCHIVED: 'مؤرشف',
      },
      assignmentStatuses: {
        ACTIVE: 'ساري',
        COMPLETED: 'مكتمل',
        TRANSFERRED: 'منقول',
        CANCELLED: 'ملغى',
      },
      equipmentCategories: {
        DIAGNOSTIC: 'تشخيصي',
        SURGICAL: 'جراحي',
        LIFE_SUPPORT: 'دعم الحياة',
        LABORATORY: 'مختبرات',
        RADIOLOGY: 'أشعة',
        COLD_CHAIN: 'سلسلة التبريد',
        POWER_WATER: 'طاقة ومياه',
        IT_COMMUNICATION: 'تقنية واتصالات',
        OTHER: 'أخرى',
      },
      equipmentConditions: {
        NEW: 'جديد',
        GOOD: 'جيد',
        FAIR: 'مقبول',
        NEEDS_REPAIR: 'يحتاج صيانة',
        OUT_OF_SERVICE: 'خارج الخدمة',
      },
      needCategories: {
        EQUIPMENT: 'معدات طبية',
        STAFFING: 'كوادر صحية',
        INFRASTRUCTURE: 'بنية تحتية',
        POWER_WATER: 'كهرباء ومياه',
        MEDICAL_SUPPLIES: 'إمدادات طبية',
        TRANSPORT: 'نقل وإسعاف',
        OTHER: 'أخرى',
      },
      needPriorities: {
        LOW: 'منخفضة',
        MEDIUM: 'متوسطة',
        HIGH: 'عالية',
        CRITICAL: 'حرجة',
      },
      needStatuses: {
        OPEN: 'مفتوح',
        UNDER_REVIEW: 'قيد المراجعة',
        APPROVED: 'معتمد',
        FULFILLED: 'مكتمل التنفيذ',
        DEFERRED: 'مؤجل',
        CANCELLED: 'ملغى',
      },
      imageTypes: {
        EXTERIOR: 'واجهة خارجية',
        DEPARTMENT: 'قسم طبي',
        EQUIPMENT: 'معدات',
        DAMAGE_ASSESSMENT: 'تقييم أضرار',
        DOCUMENTATION: 'توثيق',
        OTHER: 'أخرى',
      },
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
      subtitle: 'بيئة الإدارة المعتمدة — المرحلة الثانية',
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
      phase1ScopeTitle: 'نطاق النظام النشط',
      phase1ScopeDesc:
        'تتيح اللوحة إدارة المنشآت الصحية، الأقسام الـ ١٥، الكوادر والتكليفات، المعدات، الصور، والاحتياجات مع سجل التدقيق الكامل.',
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
      totalLabel: 'الإجمالي',
      previousPage: 'السابق',
      nextPage: 'التالي',
      pageOf: 'صفحة {current} من {last}',
      paginationLabel: 'ترقيم الصفحات',
      search: 'بحث',
      all: 'الكل',
      save: 'حفظ',
      saving: 'جاري الحفظ...',
      savedSuccess: 'تم حفظ التغييرات بنجاح.',
      cancel: 'إلغاء',
      create: 'إنشاء',
      edit: 'تعديل',
      delete: 'حذف',
      actions: 'الإجراءات',
      noData: 'لا توجد بيانات مسجلة.',
      confirmDelete: 'هل أنت متأكد من الحذف؟',
      back: 'رجوع',
      yes: 'نعم',
      no: 'لا',
    },
  },
  en: {
    app: {
      name: 'Nile Health',
      officialName: 'White Nile State Health Facilities Management System',
      tagline: 'Official health facilities management and public health information platform — White Nile State, Sudan',
      skipToContent: 'Skip to main content',
      phaseBadge: 'Phase 2 — Facilities, Workforce, Equipment & Needs',
      languageLabel: 'Language',
      switchToEnglish: 'English',
      switchToArabic: 'العربية',
    },
    nav: {
      home: 'Home',
      facilities: 'Facilities Directory',
      facilitiesManagement: 'Manage Facilities',
      staff: 'Workforce',
      assignments: 'Assignments',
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
      title: 'Health Facilities Directory — White Nile State',
      subtitle: 'Public citizen portal for approved health facility information in White Nile State.',
      phaseNoticeTitle: 'Published Facilities',
      phaseNoticeBody:
        'Only approved and published health facilities are displayed here, alongside the official locality and 15-department reference catalogs.',
      localitiesHeading: 'Reference Localities',
      departmentsHeading: 'Reference Hospital Departments (15)',
      provisionalNote: 'Locality names and codes remain provisional pending formal Ministry ratification.',
      noFakeRecordsNote: 'No fake facilities or synthetic statistics are displayed.',
      searchPlaceholder: 'Search by name or code...',
      allLocalities: 'All Localities',
      allTypes: 'All Facility Types',
      allStatuses: 'All Operational Statuses',
      allPublicationStatuses: 'All Publication Statuses',
      emergency247: '24/7 Emergency',
      beds: 'Total Beds',
      icuBeds: 'ICU Beds',
      activeDepartments: 'Active Departments',
      viewDetails: 'View Details',
      backToDirectory: 'Back to Directory',
      noFacilities: 'No published facilities match your search criteria.',
      imagesHeading: 'Public Facility Images',
      departmentsListHeading: 'Operational Departments',
      noDepartments: 'No departments registered yet.',
      noImages: 'No public images available.',
      manageTitle: 'Health Facilities Management',
      manageSubtitle: 'Create, update, publish, and archive facilities and their operational resources',
      newFacility: 'New Facility',
      editFacility: 'Edit Facility',
      publish: 'Publish',
      archive: 'Archive',
      archiveReasonPrompt: 'Enter archive reason (optional):',
      code: 'Facility Code',
      nameAr: 'Arabic Name',
      nameEn: 'English Name',
      facilityType: 'Facility Type',
      ownershipType: 'Ownership',
      locality: 'Locality',
      operationalStatus: 'Operational Status',
      publicationStatus: 'Publication Status',
      publicPhone: 'Public Phone',
      internalPhone: 'Internal Phone',
      internalEmail: 'Internal Email',
      addressAr: 'Arabic Address',
      addressEn: 'English Address',
      notes: 'Notes',
      tabs: {
        overview: 'Overview',
        departments: 'Departments',
        equipment: 'Equipment',
        images: 'Images',
        needs: 'Needs',
      },
      addDepartment: 'Activate Department',
      selectDepartment: 'Select from 15-Department Catalog',
      bedCapacity: 'Bed Capacity',
      serviceHours: 'Service Hours',
      publicVisible: 'Visible to Public',
      validationRequiredFields: 'Please enter the facility code, Arabic name, English name, and locality.',
      validationCodeFormat: 'Facility code may contain only ASCII letters, numbers, hyphens, or underscores.',
      validationIcuExceedsTotal: 'ICU beds cannot exceed total beds.',
    },
    staff: {
      title: 'Healthcare Workforce',
      subtitle: 'Clinical and support staff database records (no login accounts)',
      newStaff: 'New Staff Member',
      editStaff: 'Edit Staff Member',
      employeeCode: 'Employee Code',
      fullNameAr: 'Full Name (Arabic)',
      fullNameEn: 'Full Name (English)',
      cadreCategory: 'Cadre Category',
      specializationAr: 'Specialization (Arabic)',
      specializationEn: 'Specialization (English)',
      licenseNumber: 'License Number',
      employmentType: 'Employment Type',
      employmentStatus: 'Employment Status',
      primaryFacility: 'Primary Facility',
      privatePhone: 'Private Phone (Restricted)',
      privateEmail: 'Private Email (Restricted)',
      nationalIdMasked: 'National ID (Masked)',
      notes: 'Notes',
      noStaffNote: 'Note: Healthcare staff are database records only and do not have system login accounts.',
      assignmentsTitle: 'Staff Assignments',
      assignmentsSubtitle: 'Manage facility & department assignments while preserving historical records',
      newAssignment: 'New Assignment',
      endAssignment: 'End Assignment',
      assignmentRoleAr: 'Assignment Role (Arabic)',
      assignmentRoleEn: 'Assignment Role (English)',
      startDate: 'Start Date',
      endDate: 'End Date',
      status: 'Status',
      departmentOptional: 'Department (Optional)',
      currentOnly: 'Current Assignments Only',
      validationRequiredFields: 'Please enter the employee code and Arabic full name.',
      validationCodeFormat: 'Employee code may contain only ASCII letters, numbers, hyphens, or underscores.',
      validationEmailFormat: 'Please enter a valid email address.',
    },
    equipment: {
      title: 'Facility Equipment',
      addEquipment: 'Add Equipment',
      editEquipment: 'Edit Equipment',
      assetCode: 'Asset Code',
      nameAr: 'Name (Arabic)',
      nameEn: 'Name (English)',
      category: 'Category',
      quantityTotal: 'Total Quantity',
      quantityFunctional: 'Functional Quantity',
      conditionStatus: 'Condition',
      manufacturer: 'Manufacturer',
      lastInspectedAt: 'Last Inspected',
      departmentOptional: 'Department (Optional)',
      functionalExceedsTotal: 'Functional quantity cannot exceed total quantity.',
      validationNameRequired: 'Please enter the equipment Arabic name.',
      validationQuantitiesMin: 'Total quantity must be at least 1 and functional quantity at least 0.',
      validationAssetCodeFormat: 'Asset code may contain only ASCII letters, numbers, hyphens, or underscores.',
    },
    needs: {
      title: 'Facility Needs',
      addNeed: 'Record Need',
      editNeed: 'Edit Need',
      category: 'Category',
      titleAr: 'Title (Arabic)',
      titleEn: 'Title (English)',
      description: 'Description',
      priority: 'Priority',
      requestedQuantity: 'Requested Quantity',
      unitLabel: 'Unit',
      status: 'Status',
      reportedDate: 'Reported Date',
      targetDate: 'Target Date',
      internalNotes: 'Internal Notes',
      validationRequiredFields: 'Please enter the need Arabic title, description, and reported date.',
      validationQuantityMin: 'Requested quantity must be at least 1.',
      validationTargetBeforeReported: 'Target date cannot precede the reported date.',
    },
    images: {
      title: 'Facility Images',
      uploadImage: 'Upload Image',
      visibility: 'Visibility',
      imageType: 'Image Type',
      captionAr: 'Caption (Arabic)',
      captionEn: 'Caption (English)',
      isPrimary: 'Primary Image',
      selectFile: 'Image File (JPEG / PNG / WebP — max 2 MB)',
      publicVisibility: 'Public (Visible to Citizens)',
      privateVisibility: 'Private (Ministry Internal)',
      primaryBadge: 'Primary',
      loadError: 'Failed to load image',
    },
    enums: {
      facilityTypes: {
        TEACHING_HOSPITAL: 'Teaching Hospital',
        GENERAL_HOSPITAL: 'General Hospital',
        SPECIALTY_HOSPITAL: 'Specialty Hospital',
        RURAL_HOSPITAL: 'Rural Hospital',
        HEALTH_CENTER: 'Health Center',
        PRIMARY_CARE_UNIT: 'Primary Care Unit',
      },
      ownershipTypes: {
        GOVERNMENT: 'Government',
        MILITARY_POLICE: 'Military / Police',
        NGO: 'NGO',
        PRIVATE: 'Private',
      },
      operationalStatuses: {
        ACTIVE: 'Active',
        PARTIAL: 'Partial',
        SUSPENDED: 'Suspended',
        CLOSED: 'Closed',
      },
      publicationStatuses: {
        DRAFT: 'Draft',
        PUBLISHED: 'Published',
        ARCHIVED: 'Archived',
      },
      departmentStatuses: {
        OPERATIONAL: 'Operational',
        LIMITED: 'Limited',
        SUSPENDED: 'Suspended',
      },
      cadreCategories: {
        PHYSICIAN: 'Physician',
        SPECIALIST: 'Specialist',
        PHARMACIST: 'Pharmacist',
        NURSE: 'Nurse',
        MIDWIFE: 'Midwife',
        LAB_TECHNICIAN: 'Lab Technician',
        RADIOLOGY_TECHNICIAN: 'Radiology Technician',
        ANESTHESIA_TECHNICIAN: 'Anesthesia Technician',
        ADMIN_SUPPORT: 'Admin Support',
        OTHER: 'Other',
      },
      employmentTypes: {
        PERMANENT: 'Permanent',
        CONTRACT: 'Contract',
        SECONDED: 'Seconded',
        VOLUNTEER: 'Volunteer',
      },
      employmentStatuses: {
        ACTIVE: 'Active',
        ON_LEAVE: 'On Leave',
        SUSPENDED: 'Suspended',
        ARCHIVED: 'Archived',
      },
      assignmentStatuses: {
        ACTIVE: 'Active',
        COMPLETED: 'Completed',
        TRANSFERRED: 'Transferred',
        CANCELLED: 'Cancelled',
      },
      equipmentCategories: {
        DIAGNOSTIC: 'Diagnostic',
        SURGICAL: 'Surgical',
        LIFE_SUPPORT: 'Life Support',
        LABORATORY: 'Laboratory',
        RADIOLOGY: 'Radiology',
        COLD_CHAIN: 'Cold Chain',
        POWER_WATER: 'Power & Water',
        IT_COMMUNICATION: 'IT & Communication',
        OTHER: 'Other',
      },
      equipmentConditions: {
        NEW: 'New',
        GOOD: 'Good',
        FAIR: 'Fair',
        NEEDS_REPAIR: 'Needs Repair',
        OUT_OF_SERVICE: 'Out of Service',
      },
      needCategories: {
        EQUIPMENT: 'Equipment',
        STAFFING: 'Staffing',
        INFRASTRUCTURE: 'Infrastructure',
        POWER_WATER: 'Power & Water',
        MEDICAL_SUPPLIES: 'Medical Supplies',
        TRANSPORT: 'Transport',
        OTHER: 'Other',
      },
      needPriorities: {
        LOW: 'Low',
        MEDIUM: 'Medium',
        HIGH: 'High',
        CRITICAL: 'Critical',
      },
      needStatuses: {
        OPEN: 'Open',
        UNDER_REVIEW: 'Under Review',
        APPROVED: 'Approved',
        FULFILLED: 'Fulfilled',
        DEFERRED: 'Deferred',
        CANCELLED: 'Cancelled',
      },
      imageTypes: {
        EXTERIOR: 'Exterior',
        DEPARTMENT: 'Department',
        EQUIPMENT: 'Equipment',
        DAMAGE_ASSESSMENT: 'Damage Assessment',
        DOCUMENTATION: 'Documentation',
        OTHER: 'Other',
      },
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
      subtitle: 'Authenticated Workspace — Phase 2',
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
      phase1ScopeTitle: 'Active System Scope',
      phase1ScopeDesc:
        'Manage health facilities, the 15 mandatory departments, healthcare workforce, assignments, equipment, facility images, and needs with full audit logging.',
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
      totalLabel: 'Total',
      previousPage: 'Previous',
      nextPage: 'Next',
      pageOf: 'Page {current} of {last}',
      paginationLabel: 'Pagination',
      search: 'Search',
      all: 'All',
      save: 'Save',
      saving: 'Saving...',
      savedSuccess: 'Changes saved successfully.',
      cancel: 'Cancel',
      create: 'Create',
      edit: 'Edit',
      delete: 'Delete',
      actions: 'Actions',
      noData: 'No records found.',
      confirmDelete: 'Are you sure you want to delete this record?',
      back: 'Back',
      yes: 'Yes',
      no: 'No',
    },
  },
};
