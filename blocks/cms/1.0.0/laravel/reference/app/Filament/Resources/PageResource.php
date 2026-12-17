<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PageResource\Pages\ManagePages;
use App\Models\Page;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Auth\Access\Response;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class PageResource extends Resource
{
    protected static ?string $model = Page::class;

    public static function getAuthorizationResponse(string|UnitEnum $action, ?Model $record = null): Response
    {
        return auth()->user()?->hasAnyRole(['admin', 'editor'])
            ? parent::getAuthorizationResponse($action, $record)
            : Response::deny();
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('title')->required()->maxLength(255),
            TextInput::make('slug')->required()->regex('/^[A-Za-z0-9_-]+$/')->maxLength(255)->unique(ignoreRecord: true),
            RichEditor::make('body')->required()->fileAttachmentsAcceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])->fileAttachmentsDisk('public')->fileAttachmentsVisibility('public'),
            Select::make('status')->options(['draft' => 'Draft', 'published' => 'Published'])->default('draft')->required(),
            DateTimePicker::make('published_at'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('title'),
            TextColumn::make('status'),
            TextColumn::make('published_at'),
        ])->recordActions([
            EditAction::make(),
            DeleteAction::make(),
        ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManagePages::route('/')];
    }
}
