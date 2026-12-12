<?php

namespace Modules\ContractForge\Contracts;

/**
 * Optional capability for contractable entities that can expose a flat,
 * whitelisted set of values for rule conditions.
 *
 * Implementing this interface is what allows ConditionEvaluator to run in
 * "fail closed" mode: only keys returned here can ever be read, so a stored
 * condition can never reach an arbitrary attribute or method on the model.
 */
interface ContractConditionSource
{
    /**
     * @return array<string, mixed>
     */
    public function getConditionAttributes(): array;
}
