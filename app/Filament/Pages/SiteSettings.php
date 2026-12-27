<?php

namespace App\Filament\Pages;

use App\Models\SiteSetting;
use App\Models\User;
use BackedEnum;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class SiteSettings extends Page
{
    protected static string|BackedEnum|null $navigationIcon =
        'heroicon-o-cog-6-tooth';

    protected static ?string $navigationLabel = 'Site Settings';

    protected static ?int $navigationSort = 7;

    protected string $view = 'filament.pages.site-settings';

    public ?array $data = [];

    public static function canAccess(): bool
    {
        $user = auth('web')->user();

        return $user instanceof User
            && $user->role === 'admin'
            && (bool) $user->is_active;
    }

    public function mount(): void
    {
        abort_unless(static::canAccess(), 403);

        $settings = SiteSetting::findOrFail(1);

        $this->form->fill(
            $settings->only($settings->getFillable())
        );
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([

                Section::make('Contact Information')
                    ->icon('heroicon-o-phone')
                    ->schema([

                        TextInput::make('phone')
                            ->tel()
                            ->maxLength(30),

                        TextInput::make('email')
                            ->email()
                            ->maxLength(255),

                        TextInput::make('whatsapp')
                            ->tel()
                            ->maxLength(30),

                        TextInput::make('map_url')
                            ->label('Google Maps URL')
                            ->url()
                            ->rules(['url:http,https'])
                            ->maxLength(500),

                        Textarea::make('address_fa')
                            ->label('Persian Address')
                            ->rows(3)
                            ->maxLength(1000),

                        Textarea::make('address_en')
                            ->label('English Address')
                            ->rows(3)
                            ->maxLength(1000),

                    ])
                    ->columns(2)
                    ->columnSpanFull(),

                Section::make('Social Media')
                    ->icon('heroicon-o-globe-alt')
                    ->schema([

                        TextInput::make('instagram_url')
                            ->label('Instagram')
                            ->url()
                            ->rules(['url:http,https'])
                            ->maxLength(500),

                        TextInput::make('telegram_url')
                            ->label('Telegram')
                            ->url()
                            ->rules(['url:http,https'])
                            ->maxLength(500),

                        TextInput::make('linkedin_url')
                            ->label('LinkedIn')
                            ->url()
                            ->rules(['url:http,https'])
                            ->maxLength(500),

                    ])
                    ->columnSpanFull(),

            ])
            ->statePath('data');
    }

    public function save(): void
    {
        abort_unless(static::canAccess(), 403);

        $settings = SiteSetting::findOrFail(1);

        $settings->fill(
            $this->form->getState()
        );

        $settings->save();

        Notification::make()
            ->title('Settings saved successfully')
            ->success()
            ->send();
    }
}
