<?php

namespace Dimer47\LaravelFileDatabase\Facades;

use Dimer47\LaravelFileDatabase\FileDatabaseManager;
use Illuminate\Support\Facades\Facade;

/**
 * @method static FileDatabaseManager database(?string $name = null)
 */
class FileDatabaseFacade extends Facade
{
    protected static function getFacadeAccessor()
    {
        return 'file-database';
    }
}
