import type { MessageSchema } from '../en'

const dashboard: MessageSchema['dashboard'] = {
  welcome: 'مرحبًا بعودتك يا {name}',
  subtitle: 'إليك آخر ما يحدث في مساحة عملك.',
  delta: {
    up: 'ارتفاع بنسبة {value} {context}',
    down: 'انخفاض بنسبة {value} {context}',
    flat: 'دون تغيير {context}',
  },
  comingSoon: {
    title: 'قريبًا',
    description: 'يجري بناء هذا القسم في المرحلة القادمة.',
  },
}

export default dashboard
