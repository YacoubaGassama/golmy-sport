<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Violation d'une règle de gestion (RG…). Le message est en français et peut être montré tel quel à l'administrateur.
 */
class BusinessRuleException extends RuntimeException {}
