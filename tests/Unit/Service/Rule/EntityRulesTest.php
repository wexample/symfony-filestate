<?php

declare(strict_types=1);

namespace Wexample\SymfonyFilestate\Tests\Unit\Service\Rule;

use PHPUnit\Framework\TestCase;
use Wexample\SymfonyFilestate\Service\Rule\EntityExtendRule;
use Wexample\SymfonyFilestate\Service\Rule\RemoveDefaultIdBlockRule;

class EntityRulesTest extends TestCase
{
    public function testAnEntityWithNoParentExtendsAbstractEntity(): void
    {
        $content = <<<'PHP'
<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
class Tag implements \Stringable
{
}

PHP;

        $rectified = (new EntityExtendRule())->rectify('Tag.php', $content);

        $this->assertStringContainsString("namespace App\\Entity;\n\nuse Wexample\\SymfonyHelpers\\Entity\\AbstractEntity;\n", $rectified);
        // Where the brace lands is php-cs-fixer's business, run after.
        $this->assertMatchesRegularExpression('/class Tag extends AbstractEntity implements \\\\Stringable\s*\{/', $rectified);
    }

    public function testAClassThatIsNoEntityKeepsHavingNoParent(): void
    {
        $content = "<?php\n\nnamespace App\\Service;\n\nclass Mailer\n{\n}\n";

        $this->assertSame($content, (new EntityExtendRule())->rectify('Mailer.php', $content));
    }

    public function testTheMakerIdBlockAloneIsRemoved(): void
    {
        $content = <<<'PHP'
<?php

namespace App\Entity;

class Tag extends AbstractEntity
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    public function getId(): ?int
    {
        return $this->id;
    }
}

PHP;

        $rule = new RemoveDefaultIdBlockRule();

        $this->assertSame(
            "<?php\n\nnamespace App\\Entity;\n\nclass Tag extends AbstractEntity\n{\n}\n",
            $rule->rectify('Tag.php', $content)
        );

        // A body holding anything else is the developer's.
        $edited = str_replace('return $this->id;', 'return $this->id ?? 0;', $content);
        $this->assertSame($edited, $rule->rectify('Tag.php', $edited));
    }
}
