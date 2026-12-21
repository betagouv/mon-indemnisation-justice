<?php

declare(strict_types=1);

namespace MonIndemnisationJustice\Validator;

use Symfony\Component\Validator\Constraint;

/**
 * La valeur doit être une solution ALTCHA valide et encore jamais utilisée.
 */
#[\Attribute(\Attribute::TARGET_PROPERTY)]
class Altcha extends Constraint
{
    public const string MESSAGE = 'Veuillez confirmer que vous n’êtes pas un robot';

    public string $message = self::MESSAGE;

    public function __construct(?string $message = null, ?array $groups = null, mixed $payload = null)
    {
        parent::__construct(groups: $groups, payload: $payload);
        $this->message = $message ?? $this->message;
    }
}
