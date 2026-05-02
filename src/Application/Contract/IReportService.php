<?php
namespace Kalendarz\Application\Contract;

interface IReportService
{
    public function getDashboardStats(): array;
}