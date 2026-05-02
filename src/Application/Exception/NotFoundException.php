<?php
namespace Kalendarz\Application\Exception;

class NotFoundException extends \Exception
{
    public function __construct(string $resource = 'Recurso')
    {
        parent::__construct("$resource não encontrado");
    }
}