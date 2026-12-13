<?php

namespace Doctrine\Bundle\PHPCRBundle\Tests\Functional\DataFixtures;

use Doctrine\Bundle\PHPCRBundle\DataFixtures\PHPCRExecutor;
use Doctrine\Bundle\PHPCRBundle\Initializer\GenericInitializer;
use Doctrine\Bundle\PHPCRBundle\Initializer\InitializerManager;
use Doctrine\Bundle\PHPCRBundle\Tests\Fixtures\App\DataFixtures\PHPCR\LoadData;
use Doctrine\Bundle\PHPCRBundle\Tests\Functional\BaseTestCase;
use Doctrine\Common\DataFixtures\Purger\PHPCRPurger;
use Symfony\Component\Console\Logger\ConsoleLogger;
use Symfony\Component\Console\Output\BufferedOutput;
use Symfony\Component\Console\Output\OutputInterface;

class PHPCRExecutorTest extends BaseTestCase
{
    public function testPurgeRepository(): void
    {
        $repositoryManager = $this->getRepositoryManager();
        $repositoryManager->loadFixtures([LoadData::class]);
        $session = $repositoryManager->getDocumentManager()->getPhpcrSession();
        $this->assertTrue($session->nodeExists('/test/doc'));

        $repositoryManager->purgeRepository();

        $this->assertFalse($session->nodeExists('/test'));
    }

    public function testExecuteRunsInitializersAfterPurging(): void
    {
        $initializerManager = self::getTestContainer()->get('doctrine_phpcr.initializer_manager');
        \assert($initializerManager instanceof InitializerManager);
        $initializerManager->addInitializer(new GenericInitializer('test initializer', ['/initialized']));
        $dm = $this->getRepositoryManager()->getDocumentManager();
        $output = new BufferedOutput(OutputInterface::VERBOSITY_DEBUG);

        $executor = new PHPCRExecutor($dm, new PHPCRPurger(), $initializerManager);
        $executor->setLogger(new ConsoleLogger($output));
        $executor->execute([new LoadData()]);

        $session = $dm->getPhpcrSession();
        $this->assertTrue($session->nodeExists('/initialized'));
        $this->assertTrue($session->nodeExists('/test/doc'));
        $this->assertStringContainsString('Executing initializer: test initializer', $output->fetch());
    }
}
