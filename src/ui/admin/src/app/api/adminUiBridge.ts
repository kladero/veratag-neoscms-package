import { loadVeratagAdminConfig } from '../config/loadVeratagAdminConfig'

/** Mirrors the backend's ChannelVisitorDisclosureLanguageModeKey unique_name values exactly. */
export type ChannelVisitorDisclosureLanguageMode = 'visitor_preferred' | 'server_preferred'

/** Mirrors the backend's LanguageKey enum's bcp47 values exactly. */
export type SupportedDisclosureLanguage =
  | 'bg'
  | 'hr'
  | 'cs'
  | 'da'
  | 'nl'
  | 'en'
  | 'et'
  | 'fi'
  | 'fr'
  | 'de'
  | 'el'
  | 'hu'
  | 'ga'
  | 'it'
  | 'lv'
  | 'lt'
  | 'mt'
  | 'pl'
  | 'pt'
  | 'ro'
  | 'sk'
  | 'sl'
  | 'es'
  | 'sv'

export const SUPPORTED_DISCLOSURE_LANGUAGES: readonly SupportedDisclosureLanguage[] = [
  'bg',
  'hr',
  'cs',
  'da',
  'nl',
  'en',
  'et',
  'fi',
  'fr',
  'de',
  'el',
  'hu',
  'ga',
  'it',
  'lv',
  'lt',
  'mt',
  'pl',
  'pt',
  'ro',
  'sk',
  'sl',
  'es',
  'sv',
]

/**
 * The backend-ground-truth visitor disclosure language settings for this
 * channel, synced via /pull-synchronization. `hasBeenSynced` is false only before
 * the very first successful sync has ever populated these — the admin UI
 * must not show the editable section until this is true, since there is no
 * meaningful local default to show or edit before then.
 */
export type ChannelVisitorDisclosureLanguageSettings = {
  preferredMode: ChannelVisitorDisclosureLanguageMode | ''
  fallbackLanguageBcp47: SupportedDisclosureLanguage | ''
  hasBeenSynced: boolean
}

type SettingsResponse = {
  apiKey: string
  channelDashboardUrl: string
  channelDisplayName: string
  channelVisitorDisclosureLanguageSettings: ChannelVisitorDisclosureLanguageSettings
  compatibility: CompatibilityStatus
  hasConnectedSuccessfullyAtLeastOnce: boolean
  /** Setup checklist from hosts that need one-time setup; absent on hosts that do not. */
  hostSetup?: HostSetupStatus
  lastPullSynchronizationStatus: PullSynchronizationAttemptStatus
  veratagDashboardBaseUrl: string
}

/** Whether this plugin's own release is still accepted by the backend — see CompatibilityCheckApiService. */
export type CompatibilityStatus = {
  status: 'ok' | 'update_required' | 'disabled'
  message: string | null
}


type VerificationFileState = { exists: boolean; token: string; url: string }

export type HostSetupCheck = {
  id: string
  label: string
  state: 'ok' | 'warning' | 'action_required'
  detail: string
}

/** Host-provided setup checklist. The host words every string; the UI only renders them. */
export type HostSetupStatus = {
  title: string
  checks: HostSetupCheck[]
  actionLabel: string
  actionRequired: boolean
}

type PullSynchronizationAttemptStatus = {
  httpResponseCode: number
  httpStatusText: string
  message: string
  ok: boolean
  receivedDisclosureEntryCount: number | null
  statusSource: 'local-plugin' | 'remote-backend-response' | 'remote-http-protocol'
  updated_at: string
}

const EMPTY_PULL_SYNCHRONIZATION_STATUS: PullSynchronizationAttemptStatus = {
  httpResponseCode: 0,
  httpStatusText: '',
  message: '',
  ok: false,
  receivedDisclosureEntryCount: null,
  statusSource: 'local-plugin',
  updated_at: '',
}

type PullSynchronizationStatusResponse = {
  entryCount: number | null
  lastPullSynchronizationStatus: PullSynchronizationAttemptStatus
  nextPullSynchronizationAt: string | null
  storedContentCount: number
  storedContentSynchronizedAt: string | null
}

type PullSynchronizationRunResponse = PullSynchronizationStatusResponse & {
  batchId: number | null
  message: string
  ok: boolean
}

type SettingsUpdatePayload = {
  apiKey?: string
}

type RawRenderScriptStatus = {
  fileName: string
  requiredVersion: string
  cachedVersion: string | null
  lastFetchOk: boolean
  lastFetchErrorMessage: string | null
  lastFetchAt: string | null
}

type RenderScriptSyncStatusResponse = {
  ok: boolean
  message: string
  statuses: RawRenderScriptStatus[]
}

type RawIssue = {
  id: number | null
  reason: string
  impact: string
  message: string
  detectedAt: string | null
}

type RawEmbeddedPushApiStatus = {
  configured: boolean
  enabled: boolean
  hasSecret: boolean
  secretStub: string | null
  lastPushAttemptAt: string | null
  lastPushAttemptStatus: string | null
  lastPushAttemptStatusMessage: string | null
  lastSuccessfulPushAt: string | null
  lastSuccessfulPushMessage: string | null
}

type RawConfigurationEntry = {
  name: string
  issues: RawIssue[]
  placementRefs: string[]
  slots: Record<string, Record<string, { templateRef: string } | { custom: string }>>
}

type RawPlacementEntry = {
  name: string
  issues: RawIssue[]
  schema: { schemaName: string; schemaVersion: string }
  renderScript: { fileName: string; scriptReleaseVersion: string }
  rawParams: unknown
  slotBindings: Record<string, string>
}

type RawTextTemplateEntry = {
  name: string
  issues: RawIssue[]
  texts: Record<string, string>
}

type RawContentItem = {
  contentId: string
  contentType: string
  contentHtmlTag: string
  contentDisplay: unknown
  disclosureType: string | null
  configurationRef: string | null
  shouldBeDisclosed: boolean | null
  issues: RawIssue[]
}

type RawPage = { pageUrl: string; content: RawContentItem[] }

export type ContentOverviewIssue = RawIssue

export type ContentOverviewItem = {
  id: string
  pageUrl: string
  contentType: string
  contentHtmlTag: string
  contentDisplay: unknown
  disclosureType: string | null
  configurationRef: string | null
  configurationName: string | null
  isDisclosed: boolean | null
  issues: ContentOverviewIssue[]
}

export type ContentOverviewPage = {
  content: ContentOverviewItem[]
  totalPages: number
  totalElements: number
  pageNumber: number
  pageSize: number
  first: boolean
  last: boolean
  numberOfElements: number
  empty: boolean
}

export type ContentOverviewPageUrlOption = { pageUrl: string; contentCount: number }

export type ContentOverviewSortField =
  | 'ADDED_ORDER'
  | 'CONTENT_TYPE'
  | 'DISCLOSURE_TYPE'
  | 'PAGE_URL'
export type ContentOverviewSortDirection = 'asc' | 'desc'

export type ContentOverviewQuery = {
  searchText: string
  contentTypes: readonly string[]
  disclosureTypes: readonly string[]
  pageUrls: readonly string[]
  isDisclosed: boolean | null
  issueImpacts: readonly string[]
  sortBy: ContentOverviewSortField | null
  sortDir: ContentOverviewSortDirection
  pageNumber: number
  pageSize: number
}

/** Mirrors the backend's CmsPluginChannelPathsDto — every value is a path relative to veratagDashboardBaseUrl. */
type RawChannelPaths = {
  channelDashboardPath: string
  channelDisclosureConfigurationsPath: string
  channelDisclosureTextTemplatesPath: string
  channelDisclosurePlacementsPath: string
  channelContentManagementPath: string
  channelSettingsPath: string
}

type RawDisclosuresResponse = {
  channelDetails: {
    displayName: string | null
    paths: RawChannelPaths
    pushApiStatus: RawEmbeddedPushApiStatus | null
  }
  configurations: Record<string, RawConfigurationEntry>
  placements: Record<string, RawPlacementEntry>
  textTemplates: Record<string, RawTextTemplateEntry>
  pages: RawPage[]
}

type PushApiStatus = {
  configured: boolean
  enabled: boolean
  endpointUrl: string | null
  hasCredential: boolean
  secretStub: string | null
  lastPushAttemptAt: string | null
  lastPushAttemptStatus: 'SUCCESS' | 'FAILURE' | null
  lastPushAttemptStatusMessage: string | null
  lastSuccessfulPushAt: string | null
  lastSuccessfulPushMessage: string | null
  /** The real, fixed host REST route pushes are received at (see PushApiReceivingRouteRegistrar) — always present, independent of `configured`/`endpointUrl`. */
  receivingUrl: string
}

type PushReceivedLogEntry = {
  id: number
  receivedAt: string
  instruction: string
  ref: string | null
  appliedSuccessfully: boolean
  errorMessage: string | null
}

export type PushReceivedLogPage = {
  content: PushReceivedLogEntry[]
  totalPages: number
  totalElements: number
  pageNumber: number
  pageSize: number
  first: boolean
  last: boolean
  numberOfElements: number
  empty: boolean
}

const EMPTY_PUSH_API_STATUS: PushApiStatus = {
  configured: false,
  enabled: false,
  endpointUrl: null,
  hasCredential: false,
  secretStub: null,
  lastPushAttemptAt: null,
  lastPushAttemptStatus: null,
  lastPushAttemptStatusMessage: null,
  lastSuccessfulPushAt: null,
  lastSuccessfulPushMessage: null,
  receivingUrl: '',
}

function dispatchSettingsUpdatedEvent(settings: SettingsResponse): void {
  window.dispatchEvent(
    new CustomEvent<SettingsResponse>('veratag:settings-updated', { detail: settings }),
  )
}

type VerificationFileResponse = { verificationFile: VerificationFileState }
type ContentOverviewPageUrlsResponse = { pageUrls: ContentOverviewPageUrlOption[] }

class AdminProtocolError extends Error {}

export class BackendError extends Error {
  readonly code: string
  readonly status: number
  constructor(code: string, status: number, message: string) {
    super(message)
    this.code = code
    this.status = status
  }
}
function readObject(value: unknown): Record<string, unknown> {
  if (typeof value !== 'object' || value === null || Array.isArray(value))
    throw new AdminProtocolError('Expected JSON object.')
  return Object.fromEntries(Object.entries(value))
}
function readString(value: unknown): string {
  if (typeof value !== 'string') throw new AdminProtocolError('Expected JSON string.')
  return value
}
function readNumber(value: unknown): number {
  if (typeof value !== 'number' || !Number.isFinite(value))
    throw new AdminProtocolError('Expected finite JSON number.')
  return value
}
function readBoolean(value: unknown): boolean {
  if (typeof value !== 'boolean') throw new AdminProtocolError('Expected JSON boolean.')
  return value
}
function readChoice<const T extends string | number | boolean | null>(
  value: unknown,
  choices: readonly T[],
): T {
  for (const choice of choices) if (value === choice) return choice
  throw new AdminProtocolError('Unexpected JSON choice.')
}
function readNullable<T>(value: unknown, decoder: (value: unknown) => T): T | null {
  return value === null ? null : decoder(value)
}
function readList<T>(value: unknown, decoder: (value: unknown) => T): T[] {
  if (!Array.isArray(value)) throw new AdminProtocolError('Expected JSON list.')
  return value.map((item: unknown) => decoder(item))
}
function readMap<T>(value: unknown, decoder: (value: unknown) => T): Record<string, T> {
  return Object.fromEntries(
    Object.entries(readObject(value)).map(([key, item]) => [key, decoder(item)]),
  )
}
function readShape<T>(value: unknown, decoder: (value: Record<string, unknown>) => T): T {
  return decoder(readObject(value))
}
type JsonValue = null | boolean | string | number | JsonValue[] | { [key: string]: JsonValue }
function readJson(value: unknown): JsonValue {
  if (value === null || typeof value === 'string' || typeof value === 'boolean') return value
  if (typeof value === 'number') return readNumber(value)
  if (Array.isArray(value)) return readList(value, readJson)
  return readMap(value, readJson)
}
export function decodeSettingsResponse(value: unknown): SettingsResponse {
  return readShape(value, (object) => ({
    apiKey: readString(object['apiKey']),
    channelDashboardUrl: readString(object['channelDashboardUrl']),
    channelDisplayName: readString(object['channelDisplayName']),
    channelVisitorDisclosureLanguageSettings: decodeChannelVisitorDisclosureLanguageSettings(
      object['channelVisitorDisclosureLanguageSettings'],
    ),
    compatibility: decodeCompatibilityStatus(object['compatibility']),
    hasConnectedSuccessfullyAtLeastOnce: readBoolean(object['hasConnectedSuccessfullyAtLeastOnce']),
    ...(Object.hasOwn(object, 'hostSetup')
      ? { hostSetup: decodeHostSetupStatus(object['hostSetup']) }
      : {}),
    lastPullSynchronizationStatus: decodePullSynchronizationAttemptStatus(
      object['lastPullSynchronizationStatus'],
    ),
    veratagDashboardBaseUrl: readString(object['veratagDashboardBaseUrl']),
  }))
}
function decodeChannelVisitorDisclosureLanguageSettings(
  value: unknown,
): ChannelVisitorDisclosureLanguageSettings {
  return readShape(value, (object) => ({
    preferredMode: readChoice(object['preferredMode'], [
      'visitor_preferred',
      'server_preferred',
      '',
    ]),
    fallbackLanguageBcp47: readChoice(object['fallbackLanguageBcp47'], [
      'bg',
      'hr',
      'cs',
      'da',
      'nl',
      'en',
      'et',
      'fi',
      'fr',
      'de',
      'el',
      'hu',
      'ga',
      'it',
      'lv',
      'lt',
      'mt',
      'pl',
      'pt',
      'ro',
      'sk',
      'sl',
      'es',
      'sv',
      '',
    ]),
    hasBeenSynced: readBoolean(object['hasBeenSynced']),
  }))
}
function decodeHostSetupStatus(value: unknown): HostSetupStatus {
  return readShape(value, (object) => ({
    title: readString(object['title']),
    checks: readList(object['checks'], (item) => decodeHostSetupCheck(item)),
    actionLabel: readString(object['actionLabel']),
    actionRequired: readBoolean(object['actionRequired']),
  }))
}
function decodePullSynchronizationRunResponse(value: unknown): PullSynchronizationRunResponse {
  return {
    ...decodePullSynchronizationStatusResponse(value),
    ...readShape(value, (object) => ({
      batchId: readNullable(object['batchId'], (item) => readNumber(item)),
      message: readString(object['message']),
      ok: readBoolean(object['ok']),
    })),
  }
}
function decodePullSynchronizationStatusResponse(
  value: unknown,
): PullSynchronizationStatusResponse {
  return readShape(value, (object) => ({
    entryCount: readNullable(object['entryCount'], (item) => readNumber(item)),
    lastPullSynchronizationStatus: decodePullSynchronizationAttemptStatus(
      object['lastPullSynchronizationStatus'],
    ),
    nextPullSynchronizationAt: readNullable(object['nextPullSynchronizationAt'], (item) =>
      readString(item),
    ),
    storedContentCount: readNumber(object['storedContentCount']),
    storedContentSynchronizedAt: readNullable(object['storedContentSynchronizedAt'], (item) =>
      readString(item),
    ),
  }))
}
function decodeRawDisclosuresResponse(value: unknown): RawDisclosuresResponse {
  return readShape(value, (object) => ({
    channelDetails: readShape(object['channelDetails'], (object) => ({
      displayName: readNullable(object['displayName'], (item) => readString(item)),
      paths: decodeRawChannelPaths(object['paths']),
      pushApiStatus: readNullable(object['pushApiStatus'], (item) =>
        decodeRawEmbeddedPushApiStatus(item),
      ),
    })),
    configurations: readMap(object['configurations'], (item) => decodeRawConfigurationEntry(item)),
    placements: readMap(object['placements'], (item) => decodeRawPlacementEntry(item)),
    textTemplates: readMap(object['textTemplates'], (item) => decodeRawTextTemplateEntry(item)),
    pages: readList(object['pages'], (item) => decodeRawPage(item)),
  }))
}
function decodeContentOverviewPage(value: unknown): ContentOverviewPage {
  return readShape(value, (object) => ({
    content: readList(object['content'], (item) => decodeContentOverviewItem(item)),
    totalPages: readNumber(object['totalPages']),
    totalElements: readNumber(object['totalElements']),
    pageNumber: readNumber(object['pageNumber']),
    pageSize: readNumber(object['pageSize']),
    first: readBoolean(object['first']),
    last: readBoolean(object['last']),
    numberOfElements: readNumber(object['numberOfElements']),
    empty: readBoolean(object['empty']),
  }))
}
function decodeRenderScriptSyncStatusResponse(value: unknown): RenderScriptSyncStatusResponse {
  return readShape(value, (object) => ({
    ok: readBoolean(object['ok']),
    message: readString(object['message']),
    statuses: readList(object['statuses'], (item) => decodeRawRenderScriptStatus(item)),
  }))
}
function decodePushApiStatus(value: unknown): PushApiStatus {
  return readShape(value, (object) => ({
    configured: readBoolean(object['configured']),
    enabled: readBoolean(object['enabled']),
    endpointUrl: readNullable(object['endpointUrl'], (item) => readString(item)),
    hasCredential: readBoolean(object['hasCredential']),
    secretStub: readNullable(object['secretStub'], (item) => readString(item)),
    lastPushAttemptAt: readNullable(object['lastPushAttemptAt'], (item) => readString(item)),
    lastPushAttemptStatus: readChoice(object['lastPushAttemptStatus'], [
      'SUCCESS',
      'FAILURE',
      null,
    ]),
    lastPushAttemptStatusMessage: readNullable(object['lastPushAttemptStatusMessage'], (item) =>
      readString(item),
    ),
    lastSuccessfulPushAt: readNullable(object['lastSuccessfulPushAt'], (item) => readString(item)),
    lastSuccessfulPushMessage: readNullable(object['lastSuccessfulPushMessage'], (item) =>
      readString(item),
    ),
    receivingUrl: readString(object['receivingUrl']),
  }))
}
function decodePushReceivedLogPage(value: unknown): PushReceivedLogPage {
  return readShape(value, (object) => ({
    content: readList(object['content'], (item) => decodePushReceivedLogEntry(item)),
    totalPages: readNumber(object['totalPages']),
    totalElements: readNumber(object['totalElements']),
    pageNumber: readNumber(object['pageNumber']),
    pageSize: readNumber(object['pageSize']),
    first: readBoolean(object['first']),
    last: readBoolean(object['last']),
    numberOfElements: readNumber(object['numberOfElements']),
    empty: readBoolean(object['empty']),
  }))
}
function decodeUnregisterFromChannelResult(value: unknown): UnregisterFromChannelResult {
  return readShape(value, (object) => ({
    ok: readBoolean(object['ok']),
    backendRemovalWarning: readNullable(object['backendRemovalWarning'], (item) =>
      readString(item),
    ),
  }))
}
function decodeCompatibilityStatus(value: unknown): CompatibilityStatus {
  return readShape(value, (object) => ({
    status: readChoice(object['status'], ['ok', 'update_required', 'disabled']),
    message: readNullable(object['message'], (item) => readString(item)),
  }))
}
function decodePullSynchronizationAttemptStatus(value: unknown): PullSynchronizationAttemptStatus {
  return readShape(value, (object) => ({
    httpResponseCode: readNumber(object['httpResponseCode']),
    httpStatusText: readString(object['httpStatusText']),
    message: readString(object['message']),
    ok: readBoolean(object['ok']),
    receivedDisclosureEntryCount: readNullable(object['receivedDisclosureEntryCount'], (item) =>
      readNumber(item),
    ),
    statusSource: readChoice(object['statusSource'], [
      'local-plugin',
      'remote-backend-response',
      'remote-http-protocol',
    ]),
    updated_at: readString(object['updated_at']),
  }))
}
function decodeHostSetupCheck(value: unknown): HostSetupCheck {
  return readShape(value, (object) => ({
    id: readString(object['id']),
    label: readString(object['label']),
    state: readChoice(object['state'], ['ok', 'warning', 'action_required']),
    detail: readString(object['detail']),
  }))
}
function decodeRawChannelPaths(value: unknown): RawChannelPaths {
  return readShape(value, (object) => ({
    channelDashboardPath: readString(object['channelDashboardPath']),
    channelDisclosureConfigurationsPath: readString(object['channelDisclosureConfigurationsPath']),
    channelDisclosureTextTemplatesPath: readString(object['channelDisclosureTextTemplatesPath']),
    channelDisclosurePlacementsPath: readString(object['channelDisclosurePlacementsPath']),
    channelContentManagementPath: readString(object['channelContentManagementPath']),
    channelSettingsPath: readString(object['channelSettingsPath']),
  }))
}
function decodeRawEmbeddedPushApiStatus(value: unknown): RawEmbeddedPushApiStatus {
  return readShape(value, (object) => ({
    configured: readBoolean(object['configured']),
    enabled: readBoolean(object['enabled']),
    hasSecret: readBoolean(object['hasSecret']),
    secretStub: readNullable(object['secretStub'], (item) => readString(item)),
    lastPushAttemptAt: readNullable(object['lastPushAttemptAt'], (item) => readString(item)),
    lastPushAttemptStatus: readNullable(object['lastPushAttemptStatus'], (item) =>
      readString(item),
    ),
    lastPushAttemptStatusMessage: readNullable(object['lastPushAttemptStatusMessage'], (item) =>
      readString(item),
    ),
    lastSuccessfulPushAt: readNullable(object['lastSuccessfulPushAt'], (item) => readString(item)),
    lastSuccessfulPushMessage: readNullable(object['lastSuccessfulPushMessage'], (item) =>
      readString(item),
    ),
  }))
}
function decodeRawConfigurationEntry(value: unknown): RawConfigurationEntry {
  return readShape(value, (object) => ({
    name: readString(object['name']),
    issues: readList(object['issues'], (item) => decodeRawIssue(item)),
    placementRefs: readList(object['placementRefs'], (item) => readString(item)),
    slots: readMap(object['slots'], (item) =>
      readMap(item, (item) =>
        'templateRef' in readObject(item)
          ? readShape(item, (object) => ({
              templateRef: readString(object['templateRef']),
            }))
          : readShape(item, (object) => ({
              custom: readString(object['custom']),
            })),
      ),
    ),
  }))
}
function decodeRawPlacementEntry(value: unknown): RawPlacementEntry {
  return readShape(value, (object) => ({
    name: readString(object['name']),
    issues: readList(object['issues'], (item) => decodeRawIssue(item)),
    schema: readShape(object['schema'], (object) => ({
      schemaName: readString(object['schemaName']),
      schemaVersion: readString(object['schemaVersion']),
    })),
    renderScript: readShape(object['renderScript'], (object) => ({
      fileName: readString(object['fileName']),
      scriptReleaseVersion: readString(object['scriptReleaseVersion']),
    })),
    rawParams: readJson(object['rawParams']),
    slotBindings: readMap(object['slotBindings'], (item) => readString(item)),
  }))
}
function decodeRawTextTemplateEntry(value: unknown): RawTextTemplateEntry {
  return readShape(value, (object) => ({
    name: readString(object['name']),
    issues: readList(object['issues'], (item) => decodeRawIssue(item)),
    texts: readMap(object['texts'], (item) => readString(item)),
  }))
}
function decodeRawPage(value: unknown): RawPage {
  return readShape(value, (object) => ({
    pageUrl: readString(object['pageUrl']),
    content: readList(object['content'], (item) => decodeRawContentItem(item)),
  }))
}
function decodeContentOverviewItem(value: unknown): ContentOverviewItem {
  return readShape(value, (object) => ({
    id: readString(object['id']),
    pageUrl: readString(object['pageUrl']),
    contentType: readString(object['contentType']),
    contentHtmlTag: readString(object['contentHtmlTag']),
    contentDisplay: readJson(object['contentDisplay']),
    disclosureType: readNullable(object['disclosureType'], (item) => readString(item)),
    configurationRef: readNullable(object['configurationRef'], (item) => readString(item)),
    configurationName: readNullable(object['configurationName'], (item) => readString(item)),
    isDisclosed: readNullable(object['isDisclosed'], (item) => readBoolean(item)),
    issues: readList(object['issues'], (item) => decodeContentOverviewIssue(item)),
  }))
}
function decodeRawRenderScriptStatus(value: unknown): RawRenderScriptStatus {
  return readShape(value, (object) => ({
    fileName: readString(object['fileName']),
    requiredVersion: readString(object['requiredVersion']),
    cachedVersion: readNullable(object['cachedVersion'], (item) => readString(item)),
    lastFetchOk: readBoolean(object['lastFetchOk']),
    lastFetchErrorMessage: readNullable(object['lastFetchErrorMessage'], (item) =>
      readString(item),
    ),
    lastFetchAt: readNullable(object['lastFetchAt'], (item) => readString(item)),
  }))
}
function decodePushReceivedLogEntry(value: unknown): PushReceivedLogEntry {
  return readShape(value, (object) => ({
    id: readNumber(object['id']),
    receivedAt: readString(object['receivedAt']),
    instruction: readString(object['instruction']),
    ref: readNullable(object['ref'], (item) => readString(item)),
    appliedSuccessfully: readBoolean(object['appliedSuccessfully']),
    errorMessage: readNullable(object['errorMessage'], (item) => readString(item)),
  }))
}
function decodeRawIssue(value: unknown): RawIssue {
  return readShape(value, (object) => ({
    id: readNullable(object['id'], (item) => readNumber(item)),
    reason: readString(object['reason']),
    impact: readString(object['impact']),
    message: readString(object['message']),
    detectedAt: readNullable(object['detectedAt'], (item) => readString(item)),
  }))
}
function decodeRawContentItem(value: unknown): RawContentItem {
  return readShape(value, (object) => ({
    contentId: readString(object['contentId']),
    contentType: readString(object['contentType']),
    contentHtmlTag: readString(object['contentHtmlTag']),
    contentDisplay: readJson(object['contentDisplay']),
    disclosureType: readNullable(object['disclosureType'], (item) => readString(item)),
    configurationRef: readNullable(object['configurationRef'], (item) => readString(item)),
    shouldBeDisclosed: readNullable(object['shouldBeDisclosed'], (item) => readBoolean(item)),
    issues: readList(object['issues'], (item) => decodeRawIssue(item)),
  }))
}
function decodeContentOverviewIssue(value: unknown): ContentOverviewIssue {
  return decodeRawIssue(value)
}
function decodeVerificationFileResponse(value: unknown): VerificationFileResponse {
  return readShape(value, (object) => ({
    verificationFile: decodeVerificationFileState(object.verificationFile),
  }))
}
function decodeContentOverviewPageUrlsResponse(value: unknown): ContentOverviewPageUrlsResponse {
  return readShape(value, (object) => ({
    pageUrls: readList(object.pageUrls, (item) =>
      readShape(item, (entry) => ({
        pageUrl: readString(entry.pageUrl),
        contentCount: readNumber(entry.contentCount),
      })),
    ),
  }))
}
function decodeVerificationFileState(value: unknown): VerificationFileState {
  return readShape(value, (object) => ({
    exists: readBoolean(object.exists),
    token: readString(object.token),
    url: readString(object.url),
  }))
}

async function requestAdminUiBridge<TResponse>(
  path: string,
  decoder: (value: unknown) => TResponse,
  init?: RequestInit,
): Promise<TResponse> {
  const config = loadVeratagAdminConfig()
  const response = await fetch(`${config.restApiBaseUrl}${path}`, {
    ...init,
    credentials: config.apiAuth.credentials,
    headers: { 'Content-Type': 'application/json', ...config.apiAuth.headers },
  })
  const responseData: unknown = await response.json()
  if (!response.ok) {
    const error = readObject(responseData)
    const data = readObject(error.data)
    const status = readNumber(data.status)
    if (status !== response.status) throw new AdminProtocolError('Inconsistent error status.')
    throw new BackendError(readString(error.code), status, readString(error.message))
  }
  return decoder(responseData)
}

export async function loadAdminSettings(): Promise<SettingsResponse> {
  const response = await requestAdminUiBridge('settings', decodeSettingsResponse, { method: 'GET' })
  dispatchSettingsUpdatedEvent(response)
  return response
}

export async function updateAdminSettings(
  payload: SettingsUpdatePayload,
): Promise<SettingsResponse> {
  const response = await requestAdminUiBridge('settings', decodeSettingsResponse, {
    body: JSON.stringify(payload),
    method: 'POST',
  })
  dispatchSettingsUpdatedEvent(response)
  return response
}

export async function updateVisitorDisclosureLanguageSettings(
  preferredMode: ChannelVisitorDisclosureLanguageMode,
  fallbackLanguageBcp47: SupportedDisclosureLanguage,
): Promise<ChannelVisitorDisclosureLanguageSettings> {
  return requestAdminUiBridge(
    'visitor-disclosure-language-settings',
    decodeChannelVisitorDisclosureLanguageSettings,
    {
      body: JSON.stringify({ preferredMode, fallbackLanguageBcp47 }),
      method: 'PUT',
    },
  )
}

/** Runs the host's one-click setup action and returns the refreshed checklist. */
export async function runHostSetup(): Promise<HostSetupStatus> {
  return requestAdminUiBridge('host-setup', decodeHostSetupStatus, {
    body: JSON.stringify({}),
    method: 'POST',
  })
}

export async function loadVerificationFile(): Promise<{ verificationFile: VerificationFileState }> {
  return requestAdminUiBridge('verification-file', decodeVerificationFileResponse, {
    method: 'GET',
  })
}
export async function configureVerificationFile(
  verificationFileToken: string,
): Promise<{ verificationFile: VerificationFileState }> {
  return requestAdminUiBridge('verification-file', decodeVerificationFileResponse, {
    body: JSON.stringify({ verificationFileToken }),
    method: 'POST',
  })
}
export async function removeVerificationFile(): Promise<{
  verificationFile: VerificationFileState
}> {
  return requestAdminUiBridge('verification-file', decodeVerificationFileResponse, {
    method: 'DELETE',
  })
}

export async function runPullSynchronization(): Promise<PullSynchronizationRunResponse> {
  return requestAdminUiBridge('pull-synchronization/run', decodePullSynchronizationRunResponse, {
    body: JSON.stringify({}),
    method: 'POST',
  })
}
export async function loadPullSynchronizationStatus(): Promise<PullSynchronizationStatusResponse> {
  return requestAdminUiBridge(
    'pull-synchronization/status',
    decodePullSynchronizationStatusResponse,
    { method: 'GET' },
  )
}
export async function loadRawDisclosures(): Promise<RawDisclosuresResponse> {
  return requestAdminUiBridge('raw-disclosures', decodeRawDisclosuresResponse, { method: 'GET' })
}

function buildContentOverviewQueryString(query: ContentOverviewQuery): string {
  const params = new URLSearchParams()
  if (query.searchText.trim() !== '') params.set('searchText', query.searchText.trim())
  for (const contentType of query.contentTypes) params.append('contentType[]', contentType)
  for (const disclosureType of query.disclosureTypes)
    params.append('disclosureType[]', disclosureType)
  for (const pageUrl of query.pageUrls) params.append('pageUrl[]', pageUrl)
  if (query.isDisclosed !== null) params.set('isDisclosed', String(query.isDisclosed))
  for (const issueImpact of query.issueImpacts) params.append('issueImpact[]', issueImpact)
  if (query.sortBy !== null) {
    params.set('sortBy', query.sortBy)
    params.set('sortDir', query.sortDir)
  }
  params.set('pageNumber', String(query.pageNumber))
  params.set('pageSize', String(query.pageSize))
  return params.toString()
}

export async function loadContentOverviewPage(
  query: ContentOverviewQuery,
): Promise<ContentOverviewPage> {
  return requestAdminUiBridge(
    `content-overview?${buildContentOverviewQueryString(query)}`,
    decodeContentOverviewPage,
    {
      method: 'GET',
    },
  )
}

export async function loadContentOverviewPageUrls(): Promise<{
  pageUrls: ContentOverviewPageUrlOption[]
}> {
  return requestAdminUiBridge('content-overview/page-urls', decodeContentOverviewPageUrlsResponse, {
    method: 'GET',
  })
}

export async function loadRenderScriptSyncStatus(): Promise<RenderScriptSyncStatusResponse> {
  return requestAdminUiBridge('render-script-sync/status', decodeRenderScriptSyncStatusResponse, {
    method: 'GET',
  })
}
export async function runRenderScriptSync(): Promise<RenderScriptSyncStatusResponse> {
  return requestAdminUiBridge('render-script-sync/pull', decodeRenderScriptSyncStatusResponse, {
    body: JSON.stringify({}),
    method: 'POST',
  })
}

export async function loadPushApiStatus(): Promise<PushApiStatus> {
  return requestAdminUiBridge('push-api', decodePushApiStatus, { method: 'GET' })
}
export async function configurePushApi(): Promise<PushApiStatus> {
  return requestAdminUiBridge('push-api', decodePushApiStatus, {
    body: JSON.stringify({}),
    method: 'PUT',
  })
}
export async function setPushApiEnabled(enabled: boolean): Promise<PushApiStatus> {
  return requestAdminUiBridge('push-api/enabled', decodePushApiStatus, {
    body: JSON.stringify({ enabled }),
    method: 'PATCH',
  })
}
export async function removePushApi(): Promise<PushApiStatus> {
  return requestAdminUiBridge('push-api', decodePushApiStatus, { method: 'DELETE' })
}

export type UnregisterFromChannelResult = {
  ok: boolean
  backendRemovalWarning: string | null
}

/**
 * Tells the backend to remove this channel's push API configuration, then
 * resets this plugin's own local state back to exactly how it was on a
 * fresh install — same local reset an authenticated CHANNEL_DELETE push
 * from the backend would trigger. After this resolves, every other
 * settings/status value this admin UI holds is stale and the page should
 * reload or re-fetch everything from scratch.
 */
export async function unregisterFromChannel(): Promise<UnregisterFromChannelResult> {
  return requestAdminUiBridge('unregister-from-channel', decodeUnregisterFromChannelResult, {
    body: JSON.stringify({}),
    method: 'POST',
  })
}
export async function loadPushReceivedLogPage(
  pageNumber: number,
  pageSize: number,
): Promise<PushReceivedLogPage> {
  return requestAdminUiBridge(
    `push-api/recent?pageNumber=${encodeURIComponent(String(pageNumber))}&pageSize=${encodeURIComponent(String(pageSize))}`,
    decodePushReceivedLogPage,
    { method: 'GET' },
  )
}
export async function loadPushReceivedLog(limit = 50): Promise<PushReceivedLogEntry[]> {
  const page = await loadPushReceivedLogPage(1, limit)
  return page.content
}

export { EMPTY_PUSH_API_STATUS, EMPTY_PULL_SYNCHRONIZATION_STATUS }
export type {
  PullSynchronizationStatusResponse,
  PushApiStatus,
  PushReceivedLogEntry,
  RawChannelPaths,
  RawConfigurationEntry,
  RawContentItem,
  RawDisclosuresResponse,
  RawEmbeddedPushApiStatus,
  RawIssue,
  RawPage,
  RawPlacementEntry,
  RawRenderScriptStatus,
  RawTextTemplateEntry,
  RenderScriptSyncStatusResponse,
  SettingsResponse,
  PullSynchronizationRunResponse,
  PullSynchronizationAttemptStatus,
  VerificationFileState,
}
