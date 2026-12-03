<?php

declare(strict_types=1);

namespace Kladero\VeraTag\Controller;

use Kladero\VeraTag\Bootstrap\GeneratedBuildConfig;
use Kladero\VeraTag\Domain\Error\AccessDeniedException;
use Kladero\VeraTag\Domain\Error\ProtocolViolation;
use Kladero\VeraTag\Domain\Value\VeratagAdminPage;
use Neos\Flow\ResourceManagement\ResourceManager;
use Neos\Flow\Security\Context;
use Neos\Neos\Controller\Module\AbstractModuleController;
use Neos\Neos\Service\UserService;

class ModuleController extends AbstractModuleController
{
    public function __construct(
        protected readonly ResourceManager $resources,
        protected readonly Context $security,
        protected readonly UserService $users
    ) {
    }

    public function indexAction(string $page = 'general'): void
    {
        $user = $this->users->getBackendUser();
        if ($user === null || $this->security->getAccount() === null) {
            throw new AccessDeniedException('Administration requires an authenticated user.');
        }
        $currentPage = VeratagAdminPage::tryFrom($page);
        if ($currentPage === null) {
            throw new ProtocolViolation('Unknown administration page.');
        }
        $displayName = $user->getName()->getFullName();
        if (trim($displayName) === '') {
            throw new ProtocolViolation('The administration user has no display name.');
        }
        // Neos supplies its configured interface language when the user has not selected one.
        $interfaceLanguage = $this->users->getInterfaceLanguage();
        if (!is_string($interfaceLanguage)) {
            throw new ProtocolViolation('Invalid administration user language.');
        }
        $language = str_replace('_', '-', $interfaceLanguage);
        if (preg_match('/\A[a-zA-Z]{2,8}(?:-[a-zA-Z0-9]{1,8})*\z/', $language) !== 1) {
            throw new ProtocolViolation('Invalid administration user language.');
        }
        $token = $this->security->getCsrfProtectionToken();
        if (!is_string($token) || $token === '') {
            throw new ProtocolViolation('Missing administration request token.');
        }
        $resourceUri = $this->resources->getPublicPackageResourceUri('Kladero.VeraTag', '');
        if (trim($resourceUri) === '') {
            throw new ProtocolViolation('Missing public package resource URL.');
        }
        $base = rtrim($resourceUri, '/') . '/';
        $icons = $base . 'icons/';
        $navigation = [];
        foreach (VeratagAdminPage::cases() as $destination) {
            $navigation[] = [
                'label' => $destination->label(),
                'url' => $this->moduleUri($destination),
                'active' => $currentPage === $destination,
            ];
        }
        $bootstrap = [
            'cmsDisplayName' => 'Neos',
            'cmsArtifactKind' => 'package',
            'currentPage' => $currentPage->value,
            'currentUserDisplayName' => $displayName,
            'currentUserLanguage' => $language,
            'restApiBaseUrl' => '/veratag/admin-api/v1/',
            'apiAuth' => [
                'credentials' => 'same-origin',
                'headers' => ['X-Flow-Csrftoken' => $token],
            ],
            'assetBaseUrl' => $base,
            'iconsBaseUrl' => $icons,
            'channelDashboardUrl' => GeneratedBuildConfig::DASHBOARD_BASE_URL,
            'settingsPageUrl' => $this->moduleUri(VeratagAdminPage::SETTINGS),
            'wordmarkUrl' => $base . 'logos/veratag/vera-tag-wordmark.svg',
            'statusIcons' => [
                'success' => $icons . 'l/circle-check-big.svg',
                'failure' => $icons . 'l/circle-x.svg',
            ],
            'formIcons' => [
                'selectChevron' => $icons . 'l/chevron-down.svg',
                'server' => $icons . 'l/server.svg',
                'userRound' => $icons . 'l/user-round.svg',
            ],
        ];
        $this->view->assignMultiple([
            'navigation' => $navigation,
            'bootstrap' => json_encode(
                $bootstrap,
                JSON_THROW_ON_ERROR | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
            ),
            'script' => $base . 'admin/veratag-admin-ui.js',
            'stylesheet' => $base . 'admin/veratag-admin-ui.css',
        ]);
    }

    protected function moduleUri(VeratagAdminPage $page): string
    {
        // A module is dispatched as a subrequest; links must target the outer backend module route.
        $builder = clone $this->uriBuilder;
        $builder->setRequest($this->request->getMainRequest());
        $uri = $builder->reset()->setCreateAbsoluteUri(true)->uriFor(
            'index',
            ['module' => 'management/veratag', 'moduleArguments' => ['page' => $page->value]],
            'Backend\\Module',
            'Neos.Neos'
        );
        if ($uri === '') {
            throw new ProtocolViolation('Unable to build the administration page URL.');
        }
        return $uri;
    }
}
