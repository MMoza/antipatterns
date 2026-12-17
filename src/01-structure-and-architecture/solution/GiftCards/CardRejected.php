<?php

declare(strict_types=1);

namespace AntiPatterns\StructureAndArchitecture\solution\GiftCards;

use DomainException;

/** La tarjeta no se puede usar. El mensaje dice por que. */
final class CardRejected extends DomainException
{
}
