/** Messages for the company switcher and settings (English defines the schema). */
const company = {
  description: 'These details are used as defaults for new invoices.',
  switcher: {
    // Screen-reader prefix, read before the current company's name.
    label: 'Switch company:',
    title: 'Your companies',
    none: 'Choose a company',
    switched: 'You are now working in {company}.',
    failed: "Couldn't switch company. Please try again.",
  },
  settings: {
    title: 'Company details',
    description: 'Name, currency and default tax rate.',
    name: 'Company name',
    currency: 'Currency',
    taxRate: 'Default tax rate (%)',
    taxRateHint: 'From 0 to 100, with up to two decimals.',
    invalidTaxRate: 'Enter a number from 0 to 100 with up to two decimals.',
    save: 'Save changes',
    saving: 'Saving…',
    saved: 'The company details have been updated.',
  },
  logo: {
    title: 'Logo',
    description: 'JPG, PNG or WebP, up to {size}.',
    current: 'Company logo',
    preview: 'Preview of the new logo',
    previewHint: 'This is a preview. Upload it to save, or cancel to keep the current logo.',
    choose: 'Choose image',
    change: 'Change logo',
    upload: 'Upload',
    uploading: 'Uploading…',
    remove: 'Remove',
    removing: 'Removing…',
    uploaded: 'The logo has been updated.',
    removed: 'The logo has been removed.',
    invalidType: 'Choose a JPG, PNG or WebP image.',
    tooLarge: 'The image must be {size} or smaller.',
    confirmTitle: 'Remove the company logo?',
    confirmDescription: 'You can upload a new logo at any time.',
    confirmRemove: 'Remove logo',
  },
}

export default company
