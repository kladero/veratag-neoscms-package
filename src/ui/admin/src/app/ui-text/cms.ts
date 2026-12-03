import type { UiText } from './schema'

export const cmsUiText: UiText = {
  pageTitle: 'vera[tag] Neos | Kladero',
  identity: 'vera[tag] {{cms}} {{kind}}',
  siteIdentity: '{{cms}} site',
  kindLower: '{{kind}}',
  kindCapitalized: 'Package',
  overviewIntro:
    'Below are the details registered on the vera[tag] platform for this {{cms}} site running the vera[tag] {{kind}}.',
  welcomeIntro:
    'Welcome aboard! The vera[tag] {{cms}} {{kind}} connects your {{cms}} site to the vera[tag] platform.',
  welcomeHeading: 'How the vera[tag] {{cms}} {{kind}} Works',
  welcomeSync:
    'Once you connect the vera[tag] {{cms}} {{kind}} to the corresponding channel in the vera[tag] platform, the {{kind}} continuously synchronizes the AI content disclosures.',
  welcomePull:
    'The vera[tag] {{cms}} {{kind}} periodically pulls the latest AI content disclosure data or receives authenticated push updates.',
  welcomeServe:
    'When a visitor requests a page on your site, the vera[tag] {{cms}} {{kind}} delivers the applicable disclosure data and rendering scripts.',
  setupRequired:
    'The vera[tag] {{cms}} {{kind}} is not fully configured because no channel API key has been saved.',
  setupInstructions:
    'To connect this {{cms}} site with the vera[tag] platform, follow the channel setup instructions on vera[tag].',
  contentIntro:
    'The Content screen lists disclosure items in the local database of the vera[tag] {{cms}} {{kind}}. Items remain synchronized with the channel.',
  contentCountIntro: 'The local database of the vera[tag] {{cms}} {{kind}} currently contains',
  renderIntro:
    'The vera[tag] {{cms}} {{kind}} stores the vera[tag] renderer locally. Its version must match the channel placements.',
  renderStatusIntro: 'The table shows renderer versions cached by the vera[tag] {{cms}} {{kind}}.',
  pullIntro:
    'The vera[tag] {{cms}} {{kind}} regularly retrieves the disclosure data from the vera[tag] platform.',
  pullSetup:
    'Connect the vera[tag] {{cms}} {{kind}} to the vera[tag] platform by configuring a Pull Synchronization API Key.',
  pullNext: 'The vera[tag] {{cms}} {{kind}} will perform the next pull synchronization at',
  pushIntro:
    'The vera[tag] platform sends updates to the vera[tag] {{cms}} {{kind}}, which applies them to its local database.',
  pullKeyHelp:
    'A Pull Synchronization API Key allows the vera[tag] {{cms}} {{kind}} to securely retrieve channel data.',
  pullKeySaved: 'This key is used by the vera[tag] {{cms}} {{kind}} to retrieve channel data.',
  pullKeySchedule:
    'The vera[tag] {{cms}} {{kind}} begins periodic synchronization after a valid key is saved.',
  pushKeyHelp: 'A Push Synchronization API Key is specific to this vera[tag] {{cms}} {{kind}}.',
  pushEndpointHelp:
    'The vera[tag] platform pushes data to this {{cms}} site at the URL shown below.',
  verificationExisting: 'You must retain administrative access to this {{cms}} site.',
  verificationHow:
    'To connect this {{cms}} site to vera[tag], its domain ownership must be verified.',
  verificationLocation:
    'The vera[tag] {{cms}} {{kind}} serves the required verification text at the well-known URL shown below.',
  verificationReminder:
    'Retain administrative access to the {{cms}} site to manage the verification token.',
  removeHeading: 'Remove Package Connection to the vera[tag] Platform',
  removeQuestion: 'Remove package connection?',
  removeConfirm:
    'This removes the connection and push configuration and permanently deletes local disclosures and API keys on this {{cms}} site. The {{kind}} resets; this cannot be undone. The channel data remains on the vera[tag] platform.',
  removeSuccess:
    'The connection between the vera[tag] {{cms}} {{kind}} and vera[tag], including its remote push configuration, was removed.',
  removeRemoteWarning:
    'The connection was removed locally, but vera[tag] did not confirm removal of the remote push configuration. The platform data was not removed.',
  removeFailure: 'Failed to remove the connection from this vera[tag] {{cms}} {{kind}}.',
  removeSummary:
    'Disconnect this vera[tag] {{cms}} {{kind}} and permanently erase its locally synchronized disclosures and credentials.',
  removeLocalEffect:
    'Local data on this {{cms}} site, including disclosure entries and keys, will be deleted and this {{kind}} returned to its initial state.',
  removeRemoteEffect:
    'This does not remove the channel data on vera[tag]. It only removes this {{cms}} site’s local connection and its remote push registration.',
  removeReconnect: 'To reconnect this vera[tag] {{cms}} {{kind}}, enter a new channel API key.',
  removeButton: 'Remove package connection',
  compatibilityChecking: 'Checking package compatibility',
  compatibilityFailure: 'Unable to verify package compatibility',
  compatibilityUnsupported: 'This package version is no longer supported. Please update.',
  sitePreferred: 'Site-preferred: Serves disclosures in your {{cms}} site’s primary language.',
  sitePreferredFallback:
    'Use the configured fallback when disclosure information is unavailable in your {{cms}} site’s primary language.',
  devClockLabel: 'Current Neos Time',
  devCronLabel: 'Flow CLI scheduler',
  devPushHelp:
    'Development mode simulates push requests at the package’s receive endpoint with bearer authentication.',
  devMockHelp:
    'Development mode replaces outgoing backend calls with the packaged example responses.',
}
