<?php

namespace App\Filament\Resources\CustomInvoices\Tables;

use App\Filament\Resources\SchoolInvoices\Tables\SchoolInvoicesTable;
use Filament\Tables\Table;

class CustomInvoicesTable
{
    /**
     * The school invoice list without the school-only parts: the client
     * column instead of School, no Month column and no School filter.
     */
    public static function configure(Table $table): Table
    {
        return SchoolInvoicesTable::configure($table, forSchools: false);
    }
}
