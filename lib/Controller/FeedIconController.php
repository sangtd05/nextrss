<?php
/**
 * Nextcloud - News
 *
 * This file is licensed under the Affero General Public License version 3 or
 * later. See the COPYING file.
 */

namespace OCA\News\Controller;

use OCA\News\Constants;
use OCA\News\Service\Exceptions\ServiceNotFoundException;
use OCA\News\Service\FeedServiceV2;
use OCA\News\Utility\AppData;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\JSONResponse;
use OCP\IRequest;
use OCP\IUserSession;

class FeedIconController extends Controller
{
    private const MAX_ICON_BYTES = 524288;

    public function __construct(
        IRequest $request,
        ?IUserSession $userSession,
        private FeedServiceV2 $feedService,
        private AppData $appData
    ) {
        parent::__construct($request, $userSession);
    }

    #[NoAdminRequired]
    public function set(int $feedId)
    {
        try {
            $feed = $this->feedService->find($this->getUserId(), $feedId);
        } catch (ServiceNotFoundException $ex) {
            return new JSONResponse(['error' => 'Feed not found'], Http::STATUS_NOT_FOUND);
        }

        $icon = $this->request->getParam('icon');
        if (!is_string($icon) || !preg_match('#^data:image/(png|jpeg|webp);base64,#', $icon)) {
            return new JSONResponse(['error' => 'Invalid icon'], Http::STATUS_BAD_REQUEST);
        }

        $comma = strpos($icon, ',');
        $encoded = $comma === false ? '' : substr($icon, $comma + 1);
        $data = base64_decode($encoded, true);
        if ($data === false || $data === '' || strlen($data) > self::MAX_ICON_BYTES) {
            return new JSONResponse(['error' => 'Invalid icon'], Http::STATUS_BAD_REQUEST);
        }

        $info = @getimagesizefromstring($data);
        $allowedTypes = [IMAGETYPE_PNG, IMAGETYPE_JPEG, IMAGETYPE_WEBP];
        if ($info === false || !in_array($info[2], $allowedTypes, true)) {
            return new JSONResponse(['error' => 'Invalid icon'], Http::STATUS_BAD_REQUEST);
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->buffer($data);
        if (!in_array($mime, ['image/png', 'image/jpeg', 'image/webp'], true)) {
            return new JSONResponse(['error' => 'Invalid icon'], Http::STATUS_BAD_REQUEST);
        }

        $this->appData->putFileContent(Constants::LOGO_CUSTOM_DIR, $feed->getUrlHash(), $data);

        return ['icon' => true];
    }

    #[NoAdminRequired]
    public function delete(int $feedId)
    {
        try {
            $feed = $this->feedService->find($this->getUserId(), $feedId);
        } catch (ServiceNotFoundException $ex) {
            return new JSONResponse(['error' => 'Feed not found'], Http::STATUS_NOT_FOUND);
        }

        $this->appData->deleteFile(Constants::LOGO_CUSTOM_DIR, $feed->getUrlHash());

        return ['icon' => false];
    }
}
