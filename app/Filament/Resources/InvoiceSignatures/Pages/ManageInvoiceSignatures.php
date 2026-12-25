<?php

namespace App\Filament\Resources\InvoiceSignatures\Pages;

use App\Filament\Resources\InvoiceSignatures\InvoiceSignatureResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageInvoiceSignatures extends ManageRecords
{
    protected static string $resource = InvoiceSignatureResource::class;

    public function getSubheading(): ?string
    {
        return 'School ও Custom ইনভয়েস তৈরির সময় এখান থেকে একটা সিগনেচার বাছাই করা যায়।';
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
