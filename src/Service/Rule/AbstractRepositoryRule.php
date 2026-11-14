<?php

namespace Wexample\SymfonyFilestate\Service\Rule;

/**
 * A rule about a repository and the entity it serves.
 */
abstract class AbstractRepositoryRule extends AbstractRule
{
    /**
     * The entity a repository serves, by short name: the one its
     * `getEntityClassName()` returns, else the one its own name says
     * (`InvoiceRepository` serves `Invoice`), else none.
     */
    protected function resolveEntityShortName(
        string $content,
        string $className
    ): ?string {
        if (preg_match('/getEntityClassName\(\)\s*:\s*string\s*\{\s*return\s+(\w+)::class/s', $content, $matches)) {
            return $matches[1];
        }

        if (preg_match('/^(\w+)Repository$/', $className, $matches)) {
            return $matches[1];
        }

        return null;
    }
}
