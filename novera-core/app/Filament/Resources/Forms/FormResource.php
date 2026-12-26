<?php

declare(strict_types=1);

namespace App\Filament\Resources\Forms;

use App\Filament\Concerns\ChecksRbacPermission;
use App\Filament\Resources\Forms\Pages\ManageForms;
use App\Forms\Actions\FormService;
use App\Forms\Models\Form;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Symfony\Component\HttpFoundation\StreamedResponse;
use UnitEnum;

class FormResource extends Resource
{
    use ChecksRbacPermission;

    protected static function requiredPermissionPrefix(): string
    {
        return 'forms';
    }

    protected static ?string $model = Form::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedInboxArrowDown;

    protected static ?string $navigationLabel = 'فرم‌ساز';

    protected static ?string $modelLabel = 'فرم';

    protected static ?string $pluralModelLabel = 'فرم‌ها';

    protected static string|UnitEnum|null $navigationGroup = 'محتوا';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('title')
                    ->label('عنوان فرم')
                    ->required()
                    ->maxLength(255),
                TextInput::make('slug')
                    ->label('شناسه (slug)')
                    ->required()
                    ->maxLength(120)
                    ->regex('/^[a-z0-9\-_]+$/')
                    ->unique(ignoreRecord: true),
                TextInput::make('notify_email')
                    ->label('ایمیل اطلاع‌رسانی مدیر')
                    ->email()
                    ->maxLength(255),
                TextInput::make('success_message')
                    ->label('پیام موفقیت')
                    ->default('پیام شما با موفقیت ثبت شد.')
                    ->required()
                    ->maxLength(255),
                Toggle::make('is_active')
                    ->label('فعال')
                    ->default(true),
                Repeater::make('fields_json')
                    ->label('فیلدهای فرم')
                    ->schema([
                        TextInput::make('name')->label('نام انگلیسی فیلد')->required(),
                        TextInput::make('label')->label('برچسب فارسی')->required(),
                        Select::make('type')
                            ->label('نوع')
                            ->options([
                                'text' => 'متن کوتاه',
                                'email' => 'ایمیل',
                                'number' => 'عدد',
                                'url' => 'لینک',
                                'textarea' => 'متن بلند',
                            ])
                            ->default('text')
                            ->required(),
                        Toggle::make('required')->label('اجباری')->default(false),
                    ])
                    ->columns(4)
                    ->columnSpanFull()
                    ->required(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')->label('عنوان')->searchable()->sortable(),
                TextColumn::make('slug')->label('شناسه')->badge()->color('gray'),
                TextColumn::make('submissions_count')->label('پاسخ‌ها')->counts('submissions')->sortable(),
                IconColumn::make('is_active')->label('فعال')->boolean(),
            ])
            ->recordActions([
                Action::make('export_csv')
                    ->label('خروجی CSV')
                    ->icon(Heroicon::OutlinedArrowDownTray)
                    ->action(function (Form $record): StreamedResponse {
                        $csv = app(FormService::class)->exportCsv($record);

                        return response()->streamDownload(static function () use ($csv): void {
                            echo $csv;
                        }, "form-{$record->slug}.csv", ['Content-Type' => 'text/csv; charset=UTF-8']);
                    }),
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageForms::route('/'),
        ];
    }
}
