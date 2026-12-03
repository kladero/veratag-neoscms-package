import { loadVeratagAdminConfig } from '../config/loadVeratagAdminConfig'
import { cmsUiText } from './cms'
import type { UiText } from './schema'

export function uiText(key: keyof UiText): string {
  const config = loadVeratagAdminConfig()
  return cmsUiText[key]
    .replaceAll('{{cms}}', config.cmsDisplayName)
    .replaceAll('{{kind}}', config.cmsArtifactKind)
}
