import type { MessageSchema } from '../en'

const company: MessageSchema['company'] = {
  description: 'تُستخدم هذه البيانات كقيم افتراضية للفواتير الجديدة.',
  switcher: {
    label: 'تبديل الشركة:',
    title: 'شركاتك',
    none: 'اختر شركة',
    switched: 'أنت تعمل الآن في {company}.',
    failed: 'تعذّر تبديل الشركة. يرجى المحاولة مرة أخرى.',
  },
  settings: {
    title: 'بيانات الشركة',
    description: 'الاسم والعملة ونسبة الضريبة الافتراضية.',
    name: 'اسم الشركة',
    currency: 'العملة',
    taxRate: 'نسبة الضريبة الافتراضية (٪)',
    taxRateHint: 'من ٠ إلى ١٠٠، وبمنزلتين عشريتين كحد أقصى.',
    invalidTaxRate: 'أدخل رقمًا من ٠ إلى ١٠٠ بمنزلتين عشريتين كحد أقصى.',
    save: 'حفظ التغييرات',
    saving: 'جارٍ الحفظ…',
    saved: 'تم تحديث بيانات الشركة.',
  },
  logo: {
    title: 'الشعار',
    description: 'بصيغة JPG أو PNG أو WebP، بحجم أقصاه {size}.',
    current: 'شعار الشركة',
    preview: 'معاينة الشعار الجديد',
    previewHint: 'هذه معاينة فقط. ارفع الشعار لحفظه، أو ألغِ للإبقاء على الشعار الحالي.',
    choose: 'اختيار صورة',
    change: 'تغيير الشعار',
    upload: 'رفع',
    uploading: 'جارٍ الرفع…',
    remove: 'إزالة',
    removing: 'جارٍ الإزالة…',
    uploaded: 'تم تحديث الشعار.',
    removed: 'تمت إزالة الشعار.',
    invalidType: 'اختر صورة بصيغة JPG أو PNG أو WebP.',
    tooLarge: 'يجب ألا يتجاوز حجم الصورة {size}.',
    confirmTitle: 'إزالة شعار الشركة؟',
    confirmDescription: 'يمكنك رفع شعار جديد في أي وقت.',
    confirmRemove: 'إزالة الشعار',
  },
}

export default company
