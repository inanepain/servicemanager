<?php

/**
 * Inane: Services
 *
 * Service Manager.
 *
 * $Id$
 *
 * $Date$
 *
 * PHP version 8.6
 *
 * @author Philip Michael Raab<philip@cathedral.co.za>
 * @package inanepain\services
 * @category services
 *
 * @license UNLICENSE
 * @license https://unlicense.org/UNLICENSE UNLICENSE
 */

declare(strict_types=1);

namespace Inane\ServiceManager\Exception;

use Psr\Container\NotFoundExceptionInterface;

/**
 * NotFoundException
 *
 * Required item not found.
 *
 * @version $Version$
 */
class NotFoundException extends \Inane\Stdlib\Exception\NotFoundException implements NotFoundExceptionInterface {
    protected $code = 760;
}
