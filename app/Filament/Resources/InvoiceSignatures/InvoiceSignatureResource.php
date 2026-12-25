<?php

namespace App\Filament\Resources\InvoiceSignatures;

use App\Filament\Resources\InvoiceSignatures\Pages\ManageInvoiceSignatures;
use App\Models\InvoiceSignature;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use UnitEnum;

/**
 * The people who can sign invoices. One of them is chosen on each school or
 * custom invoice.
 */
class InvoiceSignatureResource extends Resource
{
    protected static ?string $model = InvoiceSignature::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPencilSquare;

    protected static string|UnitEnum|null $navigationGroup = 'Settings';

    protected static ?string $navigationLabel = 'Authorized signatures';

    protected static ?string $modelLabel = 'authorized signature';

    protected static ?string $slug = 'authorized-signatures';

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label('Name')
                    ->required()
                    ->maxLength(255),
                TextInput::make('designation')
                    ->label('Designation')
                    ->placeholder('Accounts Manager')
                    ->maxLength(255),
                FileUpload::make('image')
                    ->label('Signature image')
                    ->helperText('সাদা বা স্বচ্ছ (transparent) পটভূমির PNG / JPG / WebP, সর্বোচ্চ ২ MB। চারপাশের ফাঁকা অংশ কেটে দিন। খালি রাখলে হাতে সই করার দাগ ছাপা হবে।')
                    ->image()
                    ->acceptedFileTypes(['image/png', 'image/jpeg', 'image/webp'])
                    ->maxSize(2048)
                    ->disk(InvoiceSignature::IMAGE_DISK)
                    ->directory(InvoiceSignature::IMAGE_DIRECTORY)
                    ->visibility('private')
                    ->imageEditor(),
                Toggle::make('is_default')
                    ->label('Default for new invoices')
                    ->helperText('নতুন ইনভয়েসে এটা আগে থেকে বাছাই থাকবে। একবারে একটাই default হয়।')
                    ->default(fn (): bool => InvoiceSignature::defaultId() === null),
                Toggle::make('is_active')
                    ->label('Active')
                    ->helperText('বন্ধ করলে নতুন ইনভয়েসে আর বাছাই করা যাবে না, default-ও থাকবে না। আগের ইনভয়েস বদলাবে না।')
                    ->default(true),
            ])
            ->columns(1);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('name')
            ->columns([
                ImageColumn::make('image')
                    ->label('Signature')
                    ->disk(InvoiceSignature::IMAGE_DISK)
                    ->visibility('private')
                    ->placeholder('No image'),
                TextColumn::make('name')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),
                TextColumn::make('designation')
                    ->placeholder('-'),
                ToggleColumn::make('is_default')
                    ->label('Default')
                    ->disabled(fn (InvoiceSignature $record): bool => ! $record->is_active),
                ToggleColumn::make('is_active')
                    ->label('Active'),
            ])
            ->recordActions([
                EditAction::make()->iconButton(),
                DeleteAction::make()
                    ->iconButton()
                    ->modalDescription('নতুন ইনভয়েসে আর বাছাই করা যাবে না। এই সিগনেচার দিয়ে আগে তৈরি ইনভয়েস বদলাবে না।'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageInvoiceSignatures::route('/'),
        ];
    }
}
