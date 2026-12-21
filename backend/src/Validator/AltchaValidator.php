<?php

declare(strict_types=1);

namespace MonIndemnisationJustice\Validator;

use MonIndemnisationJustice\Service\Altcha\ProtectionAntiRobotAltcha;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;
use Symfony\Component\Validator\Exception\UnexpectedTypeException;

class AltchaValidator extends ConstraintValidator
{
    public function __construct(
        private readonly ProtectionAntiRobotAltcha $protectionAltcha,
    ) {
    }

    public function validate(mixed $value, Constraint $constraint): void
    {
        if (!$constraint instanceof Altcha) {
            throw new UnexpectedTypeException($constraint, Altcha::class);
        }

        if (!$this->protectionAltcha->verifier(\is_string($value) ? $value : null)) {
            $this->context->buildViolation($constraint->message)->addViolation();
        }
    }
}
