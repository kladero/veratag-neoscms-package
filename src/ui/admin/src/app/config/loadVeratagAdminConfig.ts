export type VeratagAdminPage = 'general' | 'disclosures' | 'synchronization' | 'settings'

export type VeratagAdminConfig = Readonly<{
  cmsDisplayName: string
  cmsArtifactKind: string
  currentPage: VeratagAdminPage
  currentUserDisplayName: string
  currentUserLanguage: string
  restApiBaseUrl: string
  apiAuth: Readonly<{ credentials: 'same-origin'; headers: Readonly<Record<string, string>> }>
  assetBaseUrl: string
  iconsBaseUrl: string
  channelDashboardUrl: string
  settingsPageUrl: string
  wordmarkUrl: string
  statusIcons: Readonly<{ success: string; failure: string }>
  formIcons: Readonly<{ selectChevron: string; server: string; userRound: string }>
}>

export class AdminConfigError extends Error {}

declare global {
  interface Window {
    veratagAdminConfig?: unknown
  }
}

function object(value: unknown): Record<string, unknown> {
  if (typeof value !== 'object' || value === null || Array.isArray(value)) {
    throw new AdminConfigError('Expected an administration configuration object.')
  }
  return Object.fromEntries(Object.entries(value))
}

function string(value: unknown, key: string): string {
  if (typeof value !== 'string' || value.trim() === '') {
    throw new AdminConfigError(`Invalid administration configuration: ${key}`)
  }
  return value
}

export function loadVeratagAdminConfig(): VeratagAdminConfig {
  const config = object(window.veratagAdminConfig)
  const page = config.currentPage
  if (
    page !== 'general' &&
    page !== 'disclosures' &&
    page !== 'synchronization' &&
    page !== 'settings'
  ) {
    throw new AdminConfigError('Invalid administration page.')
  }
  const apiAuth = object(config.apiAuth)
  if (apiAuth.credentials !== 'same-origin') throw new AdminConfigError('Invalid credentials mode.')
  const headers: Record<string, string> = {}
  for (const [name, value] of Object.entries(object(apiAuth.headers))) {
    headers[name] = string(value, name)
  }
  const restApiBaseUrl = string(config.restApiBaseUrl, 'restApiBaseUrl')
  if (
    !restApiBaseUrl.endsWith('/') ||
    new URL(restApiBaseUrl, window.location.origin).origin !== window.location.origin
  ) {
    throw new AdminConfigError('Invalid administration API URL.')
  }
  const language = string(config.currentUserLanguage, 'currentUserLanguage')
  if (!/^[a-zA-Z]{2,8}(?:-[a-zA-Z0-9]{1,8})*$/.test(language))
    throw new AdminConfigError('Invalid user language.')
  const status = object(config.statusIcons)
  const form = object(config.formIcons)
  return {
    cmsDisplayName: string(config.cmsDisplayName, 'cmsDisplayName'),
    cmsArtifactKind: string(config.cmsArtifactKind, 'cmsArtifactKind'),
    currentPage: page,
    currentUserDisplayName: string(config.currentUserDisplayName, 'currentUserDisplayName'),
    currentUserLanguage: language,
    restApiBaseUrl,
    apiAuth: { credentials: 'same-origin', headers },
    assetBaseUrl: string(config.assetBaseUrl, 'assetBaseUrl'),
    iconsBaseUrl: string(config.iconsBaseUrl, 'iconsBaseUrl'),
    channelDashboardUrl:
      typeof config.channelDashboardUrl === 'string'
        ? config.channelDashboardUrl
        : string(config.channelDashboardUrl, 'channelDashboardUrl'),
    settingsPageUrl: string(config.settingsPageUrl, 'settingsPageUrl'),
    wordmarkUrl: string(config.wordmarkUrl, 'wordmarkUrl'),
    statusIcons: {
      success: string(status.success, 'success'),
      failure: string(status.failure, 'failure'),
    },
    formIcons: {
      selectChevron: string(form.selectChevron, 'selectChevron'),
      server: string(form.server, 'server'),
      userRound: string(form.userRound, 'userRound'),
    },
  }
}
