<?php

namespace App\Filament\Resources;

use App\Filament\Resources\HrEmployeeResource\Pages;
use App\Models\Employee;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class HrEmployeeResource extends Resource
{
    protected static ?string $model = Employee::class;

    protected static ?string $navigationIcon = 'heroicon-o-users';

    protected static ?string $navigationLabel = 'الموظفين';

    protected static ?string $modelLabel = 'موظف';

    protected static ?string $pluralModelLabel = 'الموظفين';

    protected static ?string $navigationGroup = 'إدارة الموارد البشرية';

    protected static ?int $navigationSort = 1;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('المعلومات الشخصية')
                    ->schema([
                        Forms\Components\TextInput::make('employee_number')
                            ->label('رقم الموظف')
                            ->default(fn () => 'EMP-' . str_pad(Employee::max('id') ?? 0 + 1, 4, '0', STR_PAD_LEFT))
                            ->disabled()
                            ->dehydrated()
                            ->required(),
                        Forms\Components\TextInput::make('name_ar')
                            ->label('الاسم (عربي)')
                            ->required()
                            ->maxLength(255),
                        Forms\Components\TextInput::make('name_en')
                            ->label('الاسم (إنكليزي)')
                            ->maxLength(255),
                        Forms\Components\TextInput::make('nationality')
                            ->label('الجنسية')
                            ->required()
                            ->maxLength(255),
                        Forms\Components\DatePicker::make('date_of_birth')
                            ->label('تاريخ الميلاد')
                            ->native(false),
                        Forms\Components\Select::make('gender')
                            ->label('الجنس')
                            ->options([
                                'male' => 'ذكر',
                                'female' => 'أنثى',
                            ])
                            ->required(),
                        Forms\Components\Select::make('marital_status')
                            ->label('الحالة الاجتماعية')
                            ->options([
                                'single' => 'أعزب',
                                'married' => 'متزوج',
                                'divorced' => 'مطلق',
                                'widowed' => 'أرمل',
                            ])
                            ->required(),
                        Forms\Components\TextInput::make('national_id')
                            ->label('الرقم الوطني')
                            ->required()
                            ->unique()
                            ->maxLength(255),
                        Forms\Components\TextInput::make('place_of_registration')
                            ->label('مكان التسجيل')
                            ->maxLength(255),
                        Forms\Components\FileUpload::make('photo')
                            ->label('الصورة الشخصية')
                            ->image()
                            ->directory('employee-photos')
                            ->maxSize(2048),
                    ])
                    ->columns(3),

                Forms\Components\Section::make('معلومات الاتصال')
                    ->schema([
                        Forms\Components\TextInput::make('phone')
                            ->label('الهاتف')
                            ->required()
                            ->tel()
                            ->maxLength(255),
                        Forms\Components\TextInput::make('email')
                            ->label('البريد الإلكتروني')
                            ->email()
                            ->maxLength(255),
                        Forms\Components\Textarea::make('current_address')
                            ->label('العنوان الحالي')
                            ->rows(2),
                        Forms\Components\TextInput::make('emergency_contact_name')
                            ->label('اسم جهة الاتصال الطارئة')
                            ->maxLength(255),
                        Forms\Components\TextInput::make('emergency_contact_phone')
                            ->label('هاتف جهة الاتصال الطارئة')
                            ->tel()
                            ->maxLength(255),
                    ])
                    ->columns(2),

                Forms\Components\Section::make('معلومات العمل')
                    ->schema([
                        Forms\Components\Select::make('department_id')
                            ->label('القسم')
                            ->relationship('department', 'name_ar')
                            ->searchable()
                            ->preload()
                            ->nullable(),
                        Forms\Components\Select::make('job_title_id')
                            ->label('المسمى الوظيفي')
                            ->relationship('jobTitle', 'name_ar')
                            ->searchable()
                            ->preload()
                            ->nullable(),
                        Forms\Components\TextInput::make('department')
                            ->label('القسم (نص)')
                            ->maxLength(255)
                            ->helperText('مستخدم إذا لم يتم اختيار قسم من القائمة')
                            ->visible(fn (callable $get) => !$get('department_id')),
                        Forms\Components\TextInput::make('job_title')
                            ->label('المسمى الوظيفي (نص)')
                            ->maxLength(255)
                            ->helperText('مستخدم إذا لم يتم اختيار مسمى من القائمة')
                            ->visible(fn (callable $get) => !$get('job_title_id')),
                        Forms\Components\Select::make('direct_manager_id')
                            ->label('المدير المباشر')
                            ->relationship('directManager', 'name_ar')
                            ->searchable()
                            ->preload()
                            ->nullable(),
                        Forms\Components\Select::make('project_id')
                            ->label('المشروع')
                            ->relationship('project', 'name')
                            ->searchable()
                            ->preload()
                            ->nullable(),
                        Forms\Components\Select::make('contract_type')
                            ->label('نوع العقد')
                            ->options([
                                'full_time' => 'دوام كامل',
                                'part_time' => 'دوام جزئي',
                                'daily' => 'يومي',
                                'contractor' => 'مقاول',
                            ])
                            ->required(),
                        Forms\Components\Select::make('employment_status')
                            ->label('حالة التوظيف')
                            ->options([
                                'active' => 'نشط',
                                'suspended' => 'معلق',
                                'terminated' => 'منتهي',
                            ])
                            ->default('active')
                            ->required(),
                        Forms\Components\DatePicker::make('hire_date')
                            ->label('تاريخ التعيين')
                            ->required()
                            ->native(false),
                        Forms\Components\TextInput::make('probation_period')
                            ->label('فترة التجربة (أيام)')
                            ->numeric()
                            ->default(90),
                        Forms\Components\DatePicker::make('contract_start_date')
                            ->label('تاريخ بدء العقد')
                            ->native(false),
                        Forms\Components\DatePicker::make('contract_end_date')
                            ->label('تاريخ انتهاء العقد')
                            ->native(false),
                    ])
                    ->columns(3),

                Forms\Components\Section::make('معلومات الراتب')
                    ->schema([
                        Forms\Components\TextInput::make('basic_salary')
                            ->label('الراتب الأساسي')
                            ->numeric()
                            ->default(0),
                        Forms\Components\TextInput::make('housing_allowance')
                            ->label('بدل السكن')
                            ->numeric()
                            ->default(0),
                        Forms\Components\TextInput::make('transportation_allowance')
                            ->label('بدل المواصلات')
                            ->numeric()
                            ->default(0),
                        Forms\Components\TextInput::make('other_allowances')
                            ->label('بدلات أخرى')
                            ->numeric()
                            ->default(0),
                        Forms\Components\TextInput::make('total_salary')
                            ->label('الإجمالي')
                            ->numeric()
                            ->disabled()
                            ->dehydrated()
                            ->default(0),
                        Forms\Components\Select::make('payment_method')
                            ->label('طريقة الدفع')
                            ->options([
                                'cash' => 'نقداً',
                                'bank_transfer' => 'تحويل بنكي',
                            ])
                            ->required(),
                        Forms\Components\TextInput::make('bank_account_number')
                            ->label('رقم الحساب البنكي')
                            ->maxLength(255),
                        Forms\Components\TextInput::make('bank_name')
                            ->label('اسم البنك')
                            ->maxLength(255),
                        Forms\Components\TextInput::make('social_security_number')
                            ->label('رقم الضمان الاجتماعي')
                            ->maxLength(255),
                    ])
                    ->columns(3),

                Forms\Components\Section::make('الربط مع نظام الحضور')
                    ->schema([
                        Forms\Components\Select::make('vitahr_employee_id')
                            ->label('ربط بموظف نظام الحضور')
                            ->relationship(
                                'vitahrEmployee',
                                'emp_name',
                                // Hide Vitahr employees already linked to another local employee (cross-DB, so pluck first)
                                fn (Builder $query, ?Employee $record) => $query->whereNotIn(
                                    'id',
                                    Employee::withTrashed()
                                        ->whereNotNull('vitahr_employee_id')
                                        ->when($record, fn ($q) => $q->whereKeyNot($record->getKey()))
                                        ->pluck('vitahr_employee_id')
                                )
                            )
                            ->unique(ignoreRecord: true)
                            ->searchable()
                            ->preload()
                            ->nullable()
                            ->helperText('ربط هذا الموظف بسجل نظام الحضور Vitahr'),
                    ])
                    ->columns(1),

                Forms\Components\Section::make('ملاحظات')
                    ->schema([
                        Forms\Components\Textarea::make('notes')
                            ->label('ملاحظات')
                            ->rows(3)
                            ->columnSpanFull(),
                    ])
                    ->columns(1),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('employee_number')
                    ->label('رقم الموظف')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('name_ar')
                    ->label('الاسم')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('department.name_ar')
                    ->label('القسم')
                    ->searchable()
                    ->sortable()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('jobTitle.name_ar')
                    ->label('المسمى الوظيفي')
                    ->searchable()
                    ->sortable()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('employment_status')
                    ->label('الحالة')
                    ->badge()
                    ->color(fn (string $state): string => match($state) {
                        'active' => 'success',
                        'suspended' => 'warning',
                        'terminated' => 'danger',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match($state) {
                        'active' => 'نشط',
                        'suspended' => 'معلق',
                        'terminated' => 'منتهي',
                        default => $state,
                    }),
                Tables\Columns\TextColumn::make('phone')
                    ->label('الهاتف')
                    ->searchable()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('email')
                    ->label('البريد الإلكتروني')
                    ->searchable()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('total_salary')
                    ->label('الراتب الإجمالي')
                    ->numeric()
                    ->sortable()
                    ->toggleable(),
                Tables\Columns\IconColumn::make('vitahr_employee_id')
                    ->label('مرتبط بالحضور')
                    ->boolean()
                    ->trueIcon('heroicon-o-check-circle')
                    ->falseIcon('heroicon-o-x-circle')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('hire_date')
                    ->label('تاريخ التعيين')
                    ->date('d/m/Y')
                    ->sortable()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('تاريخ الإنشاء')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('department')
                    ->label('القسم')
                    ->relationship('department', 'name_ar')
                    ->searchable()
                    ->preload(),
                Tables\Filters\SelectFilter::make('job_title')
                    ->label('المسمى الوظيفي')
                    ->relationship('jobTitle', 'name_ar')
                    ->searchable()
                    ->preload(),
                Tables\Filters\SelectFilter::make('employment_status')
                    ->label('الحالة')
                    ->options([
                        'active' => 'نشط',
                        'suspended' => 'معلق',
                        'terminated' => 'منتهي',
                    ]),
                Tables\Filters\SelectFilter::make('project')
                    ->label('المشروع')
                    ->relationship('project', 'name')
                    ->searchable()
                    ->preload(),
                Tables\Filters\TernaryFilter::make('vitahr_employee_id')
                    ->label('مرتبط بالحضور')
                    ->placeholder('الكل')
                    ->trueLabel('مرتبط')
                    ->falseLabel('غير مرتبط'),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('created_at', 'desc');
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListEmployees::route('/'),
            'create' => Pages\CreateEmployee::route('/create'),
            'view' => Pages\ViewEmployee::route('/{record}'),
            'edit' => Pages\EditEmployee::route('/{record}/edit'),
        ];
    }
}
