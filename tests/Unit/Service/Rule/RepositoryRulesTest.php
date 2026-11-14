<?php

declare(strict_types=1);

namespace Wexample\SymfonyFilestate\Tests\Unit\Service\Rule;

use PHPUnit\Framework\TestCase;
use Wexample\SymfonyFilestate\Service\Rule\AbstractRule;
use Wexample\SymfonyFilestate\Service\Rule\RepositoryCreateNewMethodRule;
use Wexample\SymfonyFilestate\Service\Rule\RepositoryManipulatorTraitRule;
use Wexample\SymfonyFilestate\Service\Rule\RepositoryRule;
use Wexample\SymfonyFilestate\Service\Rule\RepositorySaveNewAnnotationRule;

/**
 * The repository rules, a content in and a content out: a maker-bundle
 * repository walked through all four ends as the suite writes one.
 */
class RepositoryRulesTest extends TestCase
{
    private const string MAKER_REPOSITORY = <<<'PHP'
<?php

namespace App\Repository;

use App\Entity\Invoice;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Invoice>
 */
class InvoiceRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Invoice::class);
    }

//    /**
//     * @return Invoice[] Returns an array of Invoice objects
//     */
//    public function findByExampleField($value): array
//    {
//        return $this->createQueryBuilder('i')
//            ->andWhere('i.exampleField = :val')
//            ->setParameter('val', $value)
//            ->orderBy('i.id', 'ASC')
//            ->setMaxResults(10)
//            ->getQuery()
//            ->getResult()
//        ;
//    }

//    public function findOneBySomeField($value): ?Invoice
//    {
//        return $this->createQueryBuilder('i')
//            ->andWhere('i.exampleField = :val')
//            ->setParameter('val', $value)
//            ->getQuery()
//            ->getOneOrNullResult()
//        ;
//    }
}

PHP;

    /**
     * @return list<AbstractRule>
     */
    private function rules(): array
    {
        return [
            new RepositoryRule(),
            new RepositoryManipulatorTraitRule(),
            new RepositoryCreateNewMethodRule(),
            new RepositorySaveNewAnnotationRule(),
        ];
    }

    private function rectify(
        string $content,
        AbstractRule ...$rules
    ): string {
        foreach ($rules as $rule) {
            $content = $rule->rectify('/app/src/Repository/X.php', $content);
        }

        return $content;
    }

    public function testAMakerRepositoryExtendsAbstractRepositoryAndLosesItsBoilerplate(): void
    {
        $this->assertSame(<<<'PHP'
<?php

namespace App\Repository;

use App\Entity\Invoice;
use Wexample\SymfonyHelpers\Repository\AbstractRepository;

class InvoiceRepository extends AbstractRepository
{
}

PHP, $this->rectify(self::MAKER_REPOSITORY, new RepositoryRule()));
    }

    public function testTheFourRulesWireARepositoryAndThenHaveNothingLeftToDo(): void
    {
        $expected = <<<'PHP'
<?php

namespace App\Repository;

use App\Entity\Invoice;
use Wexample\SymfonyHelpers\Repository\AbstractRepository;
use App\Entity\Traits\Manipulator\InvoiceEntityManipulatorTrait;

/**
 * @method Invoice saveNewInvoice()
 */
class InvoiceRepository extends AbstractRepository
{
    use InvoiceEntityManipulatorTrait;

    public function createNewInvoice(): Invoice
    {
        return new Invoice();
    }
}

PHP;

        $rectified = $this->rectify(self::MAKER_REPOSITORY, ...$this->rules());

        $this->assertSame($expected, $rectified);
        $this->assertSame($expected, $this->rectify($rectified, ...$this->rules()));
    }

    public function testAnImportLandsBelowTheNamespaceWhenThereIsNoImportBlock(): void
    {
        $this->assertSame(<<<'PHP'
<?php

namespace App\Repository;

use App\Entity\Traits\Manipulator\TagEntityManipulatorTrait;

class TagRepository extends AbstractRepository
{
    use TagEntityManipulatorTrait;

    public function x(): void
    {
    }
}

PHP, $this->rectify(<<<'PHP'
<?php

namespace App\Repository;

class TagRepository extends AbstractRepository
{
    public function x(): void
    {
    }
}

PHP, new RepositoryManipulatorTraitRule()));
    }

    public function testTheEntityIsTheOneGetEntityClassNameReturns(): void
    {
        $content = <<<'PHP'
<?php

namespace App\Repository;

use App\Model\Bar;

class FooRepository extends AbstractRepository
{
    public static function getEntityClassName(): string
    {
        return Bar::class;
    }
}

PHP;

        $rectified = $this->rectify($content, new RepositoryCreateNewMethodRule());

        $this->assertStringContainsString('public function createNewBar(): Bar', $rectified);
        // Imported already, from wherever: not imported twice.
        $this->assertStringNotContainsString('use App\Entity\Bar;', $rectified);
    }

    public function testAnAbstractEntityGetsNoManipulatorTrait(): void
    {
        $content = <<<'PHP'
<?php

namespace App\Repository;

class AbstractThingRepository extends AbstractRepository
{
}

PHP;

        $this->assertSame($content, $this->rectify($content, new RepositoryManipulatorTraitRule()));
    }

    public function testTheSaveNewAnnotationFollowsTheCreateNewSignature(): void
    {
        $content = <<<'PHP'
<?php

namespace App\Repository;

/**
 * @method Invoice|null find($id)
 * @method Invoice saveNewInvoice()
 */
class InvoiceRepository extends AbstractRepository
{
    public function createNewInvoice(
        string $number,
        ?Client $client = null,
    ): Invoice {
        return new Invoice();
    }
}

PHP;

        $rectified = $this->rectify($content, new RepositorySaveNewAnnotationRule());

        $this->assertStringContainsString(
            "/**\n * @method Invoice|null find(\$id)\n * @method Invoice saveNewInvoice(string \$number, ?Client \$client = null)\n */\nclass",
            $rectified
        );
    }

    public function testAClassThatIsNoRepositoryIsLeftAlone(): void
    {
        $content = "<?php\n\nnamespace App\\Service;\n\nclass Mailer\n{\n}\n";

        $this->assertSame($content, $this->rectify($content, ...$this->rules()));
    }
}
