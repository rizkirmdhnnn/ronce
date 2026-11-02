<?php

namespace App\Enums;

enum FormFieldType: string
{
    case Text = 'TEXT';
    case Textarea = 'TEXTAREA';
    case Number = 'NUMBER';
    case Date = 'DATE';
    case Select = 'SELECT';
    case Checkbox = 'CHECKBOX';

    public function label(): string
    {
        return match ($this) {
            self::Text => 'Teks singkat',
            self::Textarea => 'Teks panjang',
            self::Number => 'Angka',
            self::Date => 'Tanggal',
            self::Select => 'Pilihan',
            self::Checkbox => 'Centang',
        };
    }
}
