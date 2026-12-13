<?php

namespace Doctrine\Bundle\PHPCRBundle\Tests\Functional\Command;

use Doctrine\Bundle\PHPCRBundle\Initializer\GenericInitializer;
use Doctrine\Bundle\PHPCRBundle\Initializer\InitializerManager;
use Doctrine\Bundle\PHPCRBundle\Tests\Fixtures\App\DataFixtures\PHPCR\LoadData;
use Doctrine\Bundle\PHPCRBundle\Tests\Functional\BaseTestCase;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Component\Console\Tester\CommandTester;

class LoadFixtureCommandTest extends BaseTestCase
{
    public function testLoadFixtures(): void
    {
        self::bootKernel();
        $initializerManager = self::getTestContainer()->get('doctrine_phpcr.initializer_manager');
        \assert($initializerManager instanceof InitializerManager);
        $initializerManager->addInitializer(new GenericInitializer('test initializer', ['/initialized']));

        $application = new Application(self::$kernel);
        $commandTester = new CommandTester($application->find('doctrine:phpcr:fixtures:load'));
        $commandTester->execute(
            ['--fixtures' => [__DIR__.'/../../Fixtures/App/DataFixtures/PHPCR']],
            ['interactive' => false],
        );

        $commandTester->assertCommandIsSuccessful();
        $output = $commandTester->getDisplay();
        $this->assertStringContainsString('purging database', $output);
        $this->assertStringContainsString('Executing initializer: test initializer', $output);
        $this->assertStringContainsString('loading '.LoadData::class, $output);

        $session = $this->getRepositoryManager()->getDocumentManager()->getPhpcrSession();
        $this->assertTrue($session->nodeExists('/initialized'));
        $this->assertTrue($session->nodeExists('/test/doc'));
    }
}
