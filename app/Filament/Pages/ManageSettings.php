<?php

namespace App\Filament\Pages;

use App\Models\Setting;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ManageSettings extends Page
{
    protected static ?string $navigationLabel = 'Pengaturan Perusahaan';

    protected static ?string $title = 'Pengaturan Perusahaan';

    protected static ?string $slug = 'pengaturan';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-cog-6-tooth';

    protected static ?int $navigationSort = 100;

    /**
     * @var array<string, mixed>|null
     */
    public ?array $data = [];

    public static function canAccess(): bool
    {
        return auth()->user()?->hasRole('super_admin') ?? false;
    }

    public function mount(): void
    {
        $this->form->fill([
            'name' => config('company.name'),
            'legal_name' => config('company.legal_name'),
            'npwp' => config('company.npwp'),
            'address' => config('company.address'),
            'city' => config('company.city'),
            'country' => config('company.country'),
            'phone' => config('company.phone'),
            'email' => config('company.email'),
            'website' => config('company.website'),
            'bank_name' => config('company.bank.name'),
            'bank_account_title' => config('company.bank.account_title'),
            'bank_account_number' => config('company.bank.account_number'),
            'bank_iban' => config('company.bank.iban'),
            'bank_swift' => config('company.bank.swift'),
            'currency' => config('company.currency'),
            'ppn_rate' => (float) config('tax.ppn_rate') * 100,
            'pph_rate' => (float) config('tax.pph_rate') * 100,
        ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('save')
                ->footer([
                    Actions::make($this->getFormActions())
                        ->alignment($this->getFormActionsAlignment())
                        ->sticky($this->areFormActionsSticky())
                        ->key('form-actions'),
                ]),
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Identitas Perusahaan')
                    ->schema([
                        TextInput::make('name')
                            ->label('Nama Perusahaan')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('legal_name')
                            ->label('Nama Legal')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('npwp')
                            ->label('NPWP')
                            ->maxLength(20),
                        TextInput::make('address')
                            ->label('Alamat')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('city')
                            ->label('Kota')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('country')
                            ->label('Negara')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('phone')
                            ->label('Telepon')
                            ->tel()
                            ->maxLength(50),
                        TextInput::make('email')
                            ->label('Email')
                            ->email()
                            ->maxLength(255),
                        TextInput::make('website')
                            ->label('Website')
                            ->url()
                            ->maxLength(255),
                    ])
                    ->columns(2),
                Section::make('Data Bank')
                    ->schema([
                        TextInput::make('bank_name')
                            ->label('Nama Bank')
                            ->maxLength(255),
                        TextInput::make('bank_account_title')
                            ->label('Atas Nama')
                            ->maxLength(255),
                        TextInput::make('bank_account_number')
                            ->label('No. Rekening')
                            ->maxLength(100),
                        TextInput::make('bank_swift')
                            ->label('SWIFT')
                            ->maxLength(20),
                        TextInput::make('bank_iban')
                            ->label('IBAN (opsional)')
                            ->maxLength(50),
                    ])
                    ->columns(2),
                Section::make('Pajak & Mata Uang')
                    ->schema([
                        Select::make('currency')
                            ->label('Mata Uang')
                            ->options([
                                'IDR' => 'IDR - Rupiah',
                                'USD' => 'USD - US Dollar',
                                'AED' => 'AED - Dirham',
                            ])
                            ->required(),
                        TextInput::make('ppn_rate')
                            ->label('PPN')
                            ->numeric()
                            ->minValue(0)
                            ->maxValue(100)
                            ->suffix('%'),
                        TextInput::make('pph_rate')
                            ->label('PPh')
                            ->numeric()
                            ->minValue(0)
                            ->maxValue(100)
                            ->suffix('%'),
                    ])
                    ->columns(3),
            ])
            ->statePath('data');
    }

    public function save(): void
    {
        $data = $this->form->getState();

        $settings = [
            'company.name' => $data['name'],
            'company.legal_name' => $data['legal_name'],
            'company.npwp' => $data['npwp'] ?? '',
            'company.address' => $data['address'],
            'company.city' => $data['city'],
            'company.country' => $data['country'],
            'company.phone' => $data['phone'] ?? '',
            'company.email' => $data['email'] ?? '',
            'company.website' => $data['website'] ?? '',
            'company.bank.name' => $data['bank_name'] ?? '',
            'company.bank.account_title' => $data['bank_account_title'] ?? '',
            'company.bank.account_number' => $data['bank_account_number'] ?? '',
            'company.bank.iban' => $data['bank_iban'] ?? '',
            'company.bank.swift' => $data['bank_swift'] ?? '',
            'company.currency' => $data['currency'],
            'tax.ppn_rate' => round(((float) $data['ppn_rate']) / 100, 4),
            'tax.pph_rate' => round(((float) $data['pph_rate']) / 100, 4),
        ];

        foreach ($settings as $key => $value) {
            Setting::set($key, $value);
        }

        Notification::make()
            ->success()
            ->title('Pengaturan berhasil disimpan.')
            ->send();
    }

    /**
     * @return array<Action>
     */
    public function getFormActions(): array
    {
        return [
            Action::make('save')
                ->label('Simpan')
                ->submit('save')
                ->keyBindings(['mod+s']),
        ];
    }
}
