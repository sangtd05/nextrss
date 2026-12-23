<?php

declare(strict_types=1);

namespace OCA\News\BackgroundJob;

use OCA\News\AppInfo\Application;
use OCA\News\Service\SelfUpdateService;
use OCP\AppFramework\Utility\ITimeFactory;
use OCP\BackgroundJob\IJob;
use OCP\BackgroundJob\TimedJob;
use OCP\IAppConfig;
use OCP\IGroupManager;
use OCP\Notification\IManager as INotificationManager;
use Psr\Log\LoggerInterface;

/**
 * Daily: looks for a newer release of the fork repository. Installs it when auto-update is on,
 * otherwise tells the admins once per new version.
 */
class SelfUpdateCheck extends TimedJob
{
    public function __construct(
        ITimeFactory $time,
        private SelfUpdateService $selfUpdate,
        private IAppConfig $appConfig,
        private IGroupManager $groupManager,
        private INotificationManager $notifications,
        private LoggerInterface $logger,
    ) {
        parent::__construct($time);
        $this->setInterval(24 * 3600);
        $this->setTimeSensitivity(IJob::TIME_INSENSITIVE);
    }

    #[\Override]
    protected function run($argument): void
    {
        try {
            $state = $this->selfUpdate->state(true);
        } catch (\Throwable $e) {
            $this->logger->info('News self-update check failed: ' . $e->getMessage());
            return;
        }
        if (!$state['available']) {
            return;
        }
        if ($this->appConfig->getValueBool(Application::NAME, 'auto_update', false)) {
            try {
                $this->selfUpdate->update();
            } catch (\Throwable $e) {
                $this->logger->warning('News self-update failed: ' . $e->getMessage());
            }
            return;
        }
        $notified = $this->appConfig->getValueString(Application::NAME, 'update_notified_version', '');
        if ($notified === $state['latest']) {
            return;
        }
        $admins = $this->groupManager->get('admin');
        if ($admins !== null) {
            foreach ($admins->getUsers() as $admin) {
                $notification = $this->notifications->createNotification();
                $notification->setApp(Application::NAME)
                    ->setUser($admin->getUID())
                    ->setDateTime(new \DateTime())
                    ->setObject('update', 'news-' . $state['latest'])
                    ->setSubject('update_available', ['app' => 'News', 'version' => $state['latest']]);
                $this->notifications->notify($notification);
            }
        }
        $this->appConfig->setValueString(Application::NAME, 'update_notified_version', (string)$state['latest']);
    }
}
