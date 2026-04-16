<?php

declare(strict_types = 1);

namespace Civi\Api4;

/**
 * BankAccount entity.
 *
 * Provided by the CiviBanking extension.
 *
 * @package Civi\Api4
 */
class BankAccount extends Generic\DAOEntity {
  public static function permissions() {
    return [
      'meta' => ['access CiviCRM'],
      'default' => ['administer CiviCRM'],
      'get' => ['access CiviCRM'],
      'autocomplete' => ['access CiviCRM'],
    ];
  }

}
