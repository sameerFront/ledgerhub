/** Messages for the dashboard feature (English defines the schema). */
const dashboard = {
  welcome: 'Welcome back, {name}',
  subtitle: "Here's what's happening in your workspace.",
  delta: {
    // Screen-reader sentences; {value} is the formatted percentage, {context} e.g. "vs last month".
    up: 'Up {value} {context}',
    down: 'Down {value} {context}',
    flat: 'No change {context}',
  },
  comingSoon: {
    title: 'Coming soon',
    description: 'This section is being built in the next wave.',
  },
}

export default dashboard
