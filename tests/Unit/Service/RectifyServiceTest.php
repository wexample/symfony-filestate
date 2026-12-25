<?php

declare(strict_types=1);

namespace Wexample\SymfonyFilestate\Tests\Unit\Service;

use PHPUnit\Framework\TestCase;
use Wexample\SymfonyFilestate\Service\RectifyService;
use Wexample\SymfonyFilestate\Service\Rule\EntityExtendRule;

class RectifyServiceTest extends TestCase
{
    private const string ENTITY = "<?php\n\nnamespace App\\Entity;\n\nuse Doctrine\\ORM\\Mapping as ORM;\n\n#[ORM\\Entity]\nclass Tag\n{\n}\n";

    private string $directory;

    protected function setUp(): void
    {
        $this->directory = sys_get_temp_dir().'/'.uniqid('rectify', true);
        mkdir($this->directory);
    }

    protected function tearDown(): void
    {
        array_map('unlink', glob($this->directory.'/*') ?: []);
        rmdir($this->directory);
    }

    public function testOnlyTheFilesARuleChangesComeBackAndAMissingOneIsSaid(): void
    {
        file_put_contents($this->directory.'/Tag.php', self::ENTITY);
        file_put_contents($this->directory.'/Mailer.php', "<?php\n\nnamespace App\\Service;\n\nclass Mailer\n{\n}\n");

        $result = $this->rectify(['Tag.php', 'Mailer.php', 'Gone.php']);

        $this->assertSame([$this->directory.'/Tag.php'], array_keys($result['files']));
        $this->assertStringContainsString('class Tag extends AbstractEntity', $result['files'][$this->directory.'/Tag.php']);
        $this->assertSame(
            ['entity_extend: '.$this->directory.'/Tag.php', 'missing_file: '.$this->directory.'/Gone.php'],
            $result['violations']
        );
    }

    public function testAFileThatCannotBeReadIsSaidSoAndNotGivenBackEmpty(): void
    {
        file_put_contents($this->directory.'/Tag.php', self::ENTITY);
        chmod($this->directory.'/Tag.php', 0);

        if (is_readable($this->directory.'/Tag.php')) {
            $this->markTestSkipped('Run as a user no file is closed to.');
        }

        $result = $this->rectify(['Tag.php']);

        // Given back, even empty, it is what the writer puts in the file.
        $this->assertSame([], $result['files']);
        $this->assertSame(['unreadable_file: '.$this->directory.'/Tag.php'], $result['violations']);
    }

    /**
     * @param string[] $names
     *
     * @return array{files: array<string, string>, violations: string[]}
     */
    private function rectify(array $names): array
    {
        return (new RectifyService([new EntityExtendRule()]))->rectify(
            [EntityExtendRule::getName()],
            array_map(fn (string $name): string => $this->directory.'/'.$name, $names)
        );
    }
}
