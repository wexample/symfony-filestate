<?php

declare(strict_types=1);

namespace Wexample\SymfonyFilestate\Tests\Unit\Command;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\HttpKernel\KernelInterface;
use Wexample\SymfonyFilestate\Command\RectifyCommand;
use Wexample\SymfonyFilestate\Service\RectifyService;
use Wexample\SymfonyFilestate\Service\Rule\EntityExtendRule;
use Wexample\SymfonyHelpers\Service\BundleService;

class RectifyCommandTest extends TestCase
{
    private string $file;

    protected function setUp(): void
    {
        $this->file = sys_get_temp_dir().'/'.uniqid('rectify', true).'.php';
    }

    protected function tearDown(): void
    {
        unlink($this->file);
    }

    public function testTheChangedFilesAreAnsweredAsJson(): void
    {
        file_put_contents($this->file, "<?php\n\nnamespace App\\Entity;\n\n#[ORM\\Entity]\nclass Tag\n{\n}\n");

        $tester = $this->rectify();

        $this->assertSame(Command::SUCCESS, $tester->getStatusCode());

        $answer = json_decode($tester->getDisplay(), true, flags: JSON_THROW_ON_ERROR);

        $this->assertSame(['entity_extend: '.$this->file], $answer['violations']);
        $this->assertStringContainsString('class Tag extends AbstractEntity', $answer['files'][$this->file]);
    }

    public function testAnAnswerThatCannotBeWrittenAsJsonIsAnErrorNotAnEmptySuccess(): void
    {
        // A file kept in Latin-1: its accent is no UTF-8, which is all JSON
        // carries.
        file_put_contents($this->file, "<?php\n\nnamespace App\\Entity;\n\n// Cl\xE9\n#[ORM\\Entity]\nclass Tag\n{\n}\n");

        $tester = $this->rectify();

        $this->assertSame(Command::FAILURE, $tester->getStatusCode());
        $this->assertArrayHasKey('error', json_decode($tester->getDisplay(), true, flags: JSON_THROW_ON_ERROR));
    }

    private function rectify(): CommandTester
    {
        $tester = new CommandTester(new RectifyCommand(
            new BundleService($this->createStub(KernelInterface::class)),
            new RectifyService([new EntityExtendRule()]),
        ));

        $tester->setInputs([json_encode(['rules' => [EntityExtendRule::getName()], 'paths' => [$this->file]])]);
        $tester->execute([]);

        return $tester;
    }
}
