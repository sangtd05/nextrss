<?php

declare(strict_types=1);

namespace OCA\News\Controller;

use OCA\News\AppInfo\Application;
use OCA\News\Service\SelfUpdateService;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\JSONResponse;
use OCP\IAppConfig;
use OCP\IRequest;

/** Admin-only: self-update status, update and settings. */
class AdminController extends Controller
{
    public function __construct(
        IRequest $request,
        private SelfUpdateService $selfUpdate,
        private IAppConfig $appConfig,
    ) {
        parent::__construct(Application::NAME, $request);
    }

    public function selfUpdateStatus(bool $check = false): JSONResponse
    {
        return new JSONResponse([
            'self' => $this->selfUpdate->state($check),
            'settings' => $this->readSettings(),
        ]);
    }

    public function selfUpdate(): JSONResponse
    {
        @set_time_limit(0);
        ignore_user_abort(true);
        try {
            return new JSONResponse($this->selfUpdate->update());
        } catch (\Throwable $e) {
            return new JSONResponse(['error' => $e->getMessage()], Http::STATUS_BAD_REQUEST);
        }
    }

    public function updateSettings(?bool $autoUpdate = null, ?string $githubToken = null): JSONResponse
    {
        if ($autoUpdate !== null) {
            $this->appConfig->setValueBool(Application::NAME, 'auto_update', $autoUpdate);
        }
        if ($githubToken !== null) {
            $this->appConfig->setValueString(Application::NAME, 'github_token', trim($githubToken), sensitive: true);
        }
        return new JSONResponse($this->readSettings());
    }

    /** @return array{autoUpdate: bool, githubToken: bool} */
    private function readSettings(): array
    {
        return [
            'autoUpdate' => $this->appConfig->getValueBool(Application::NAME, 'auto_update', false),
            'githubToken' => $this->appConfig->getValueString(Application::NAME, 'github_token', '') !== '',
        ];
    }
}
