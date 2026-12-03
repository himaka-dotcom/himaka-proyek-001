<?php

namespace App\Exceptions;

use InvalidArgumentException;

/** Pelanggaran aturan bisnis order -> dipetakan ke 422, bukan 500. */
class OrderRuleViolation extends InvalidArgumentException {}
