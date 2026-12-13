<?php

namespace Doctrine\Bundle\PHPCRBundle\DataFixtures;

use Doctrine\Bundle\PHPCRBundle\Initializer\InitializerManager;
use Doctrine\Common\DataFixtures\Executor\AbstractExecutor;
use Doctrine\Common\DataFixtures\Purger\PHPCRPurger;
use Doctrine\ODM\PHPCR\DocumentManagerInterface;

/**
 * Class responsible for executing data fixtures.
 *
 * @author Daniel Leech <daniel@dantleech.com>
 */
final class PHPCRExecutor extends AbstractExecutor
{
    public function __construct(
        private DocumentManagerInterface $dm,
        ?PHPCRPurger $purger = null,
        private ?InitializerManager $initializerManager = null,
    ) {
        parent::__construct($dm);
        if ($purger) {
            $purger->setDocumentManager($dm);
            $this->setPurger($purger);
        }
    }

    public function purge(): void
    {
        parent::purge();

        if ($this->initializerManager) {
            $logger = $this->logger;
            $this->initializerManager->setLoggingClosure($logger ? static function (string $message) use ($logger): void {
                $logger->debug($message);
            } : null);
            $this->initializerManager->initialize();
        }
    }

    public function execute(array $fixtures, bool $append = false): void
    {
        $that = $this;

        $function = static function ($dm) use ($append, $that, $fixtures): void {
            if (false === $append) {
                $that->purge();
            }

            foreach ($fixtures as $fixture) {
                $that->load($dm, $fixture);
            }
        };

        if (method_exists($this->dm, 'transactional')) {
            $this->dm->transactional($function);
        } else {
            $function($this->dm);
        }
    }

    public function getObjectManager(): DocumentManagerInterface
    {
        return $this->dm;
    }
}
