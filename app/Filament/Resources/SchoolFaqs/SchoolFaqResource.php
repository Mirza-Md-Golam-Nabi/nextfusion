<?php

namespace App\Filament\Resources\SchoolFaqs;

use App\Enums\SchoolFaqAudience;
use App\Filament\Resources\SchoolFaqs\Pages\ManageSchoolFaqs;
use App\Jobs\PushSchoolFaqsToAllSchools;
use App\Models\SchoolFaq;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\MarkdownEditor;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use UnitEnum;

/**
 * The School Management software's FAQ. Written only here and sent to every
 * school the moment it is saved - the schools themselves can't edit it.
 */
class SchoolFaqResource extends Resource
{
    protected static ?string $model = SchoolFaq::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedQuestionMarkCircle;

    protected static string|UnitEnum|null $navigationGroup = 'Software';

    protected static ?string $navigationLabel = 'School FAQ';

    protected static ?string $modelLabel = 'FAQ';

    protected static ?string $pluralModelLabel = 'School FAQ';

    protected static ?int $navigationSort = 6;

    protected static ?string $recordTitleAttribute = 'question';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('category')
                    ->label('Category')
                    ->helperText('একই বিষয়ের প্রশ্ন স্কুলে একসাথে দেখায়, যেমন: মার্কস এন্ট্রি, উপস্থিতি।')
                    ->required()
                    ->maxLength(255)
                    ->datalist(fn (): array => SchoolFaq::query()->distinct()->orderBy('category')->pluck('category')->all()),
                TextInput::make('question')
                    ->required()
                    ->maxLength(255),
                MarkdownEditor::make('answer')
                    ->required()
                    ->maxLength(65000)
                    ->toolbarButtons([
                        ['bold', 'italic', 'link'],
                        ['bulletList', 'orderedList'],
                        ['undo', 'redo'],
                    ]),
                ToggleButtons::make('audience')
                    ->label('Who sees it')
                    ->helperText('Admin: শুধু স্কুলের admin প্যানেলে। Teacher: admin ও teacher দুই প্যানেলেই।')
                    ->options(SchoolFaqAudience::class)
                    ->default(SchoolFaqAudience::Teacher->value)
                    ->inline()
                    ->required(),
                TextInput::make('sort_order')
                    ->label('Order')
                    ->helperText('ছোট সংখ্যা আগে দেখায়।')
                    ->integer()
                    ->minValue(0)
                    ->default(fn (): int => ((int) SchoolFaq::query()->max('sort_order')) + 1)
                    ->required(),
                Toggle::make('is_active')
                    ->label('Show in schools')
                    ->default(true),
            ])
            ->columns(1);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->paginated([25, 50, 'all'])
            ->defaultPaginationPageOption(25)
            ->columns([
                TextColumn::make('sort_order')
                    ->label('#')
                    ->sortable(),
                TextColumn::make('question')
                    ->searchable()
                    ->weight('bold')
                    ->wrap()
                    ->description(fn (SchoolFaq $record): string => str($record->answer)->stripTags()->limit(90)->toString()),
                TextColumn::make('category')
                    ->badge()
                    ->color('gray')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('audience')
                    ->label('Who sees it')
                    ->badge()
                    ->color(fn (SchoolFaqAudience $state): string => $state === SchoolFaqAudience::Teacher ? 'info' : 'gray'),
                IconColumn::make('is_active')
                    ->label('In schools')
                    ->boolean(),
            ])
            ->filters([
                SelectFilter::make('audience')
                    ->label('Who sees it')
                    ->options(SchoolFaqAudience::class),
                SelectFilter::make('category')
                    ->options(fn (): array => SchoolFaq::query()->distinct()->orderBy('category')->pluck('category', 'category')->all()),
                TernaryFilter::make('is_active')
                    ->label('In schools'),
            ])
            ->recordActions([
                EditAction::make()->iconButton()->modalWidth('2xl'),
                DeleteAction::make()->iconButton(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->after(fn () => PushSchoolFaqsToAllSchools::dispatch()),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageSchoolFaqs::route('/'),
        ];
    }
}
