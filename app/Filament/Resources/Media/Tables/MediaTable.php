<?php

namespace App\Filament\Resources\Media\Tables;

use App\Models\Media;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Grid;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\Layout\Stack;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Storage;

class MediaTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->contentGrid([
                'md' => 3,
                'xl' => 4,
            ])
            ->columns([
                Stack::make([
                    ImageColumn::make('path')
                        ->disk('public')
                        ->imageWidth('100%')
                        ->imageHeight('11rem')
                        ->extraImgAttributes([
                            'class' => 'w-full rounded-lg object-cover',
                        ]),
                    TextColumn::make('filename')
                        ->label('Nama File')
                        ->weight('medium')
                        ->limit(32)
                        ->searchable()
                        ->sortable(),
                ])->space(2),
            ])
            ->filters([
                //
            ])
            ->recordAction('detail')
            ->recordActions([
                ViewAction::make('detail')
                    ->label('Detail')
                    ->modalHeading(fn (Media $record): string => $record->filename ?: basename((string) $record->path))
                    ->modalWidth('2xl')
                    ->schema([
                        ImageEntry::make('path')
                            ->hiddenLabel()
                            ->disk('public')
                            ->imageWidth('100%')
                            ->imageHeight('auto')
                            ->extraImgAttributes([
                                'class' => 'mx-auto max-h-96 rounded-lg object-contain',
                            ]),
                        Grid::make(2)
                            ->schema([
                                TextEntry::make('filename')
                                    ->label('Nama File'),
                                TextEntry::make('caption')
                                    ->label('Keterangan / Caption')
                                    ->placeholder('-'),
                                TextEntry::make('mime_type')
                                    ->label('MIME')
                                    ->placeholder('-'),
                                TextEntry::make('size')
                                    ->label('Ukuran')
                                    ->formatStateUsing(fn (?int $state): string => $state ? number_format($state / 1024, 1).' KB' : '-'),
                                TextEntry::make('uploader.name')
                                    ->label('Pengunggah')
                                    ->placeholder('-'),
                                TextEntry::make('created_at')
                                    ->label('Diunggah')
                                    ->dateTime('d M Y H:i'),
                            ]),
                    ])
                    ->extraModalFooterActions([
                        self::downloadAction('modal_download')->button(),
                        Action::make('open_url')
                            ->label('Buka Gambar')
                            ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                            ->color('gray')
                            ->url(fn (Media $record): string => Storage::disk('public')->url($record->path), shouldOpenInNewTab: true),
                    ]),
                self::downloadAction(),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    protected static function downloadAction(string $name = 'download'): Action
    {
        return Action::make($name)
            ->label('Download')
            ->icon(Heroicon::OutlinedArrowDownTray)
            ->color('primary')
            ->action(function (Media $record) {
                if (blank($record->path) || ! Storage::disk('public')->exists($record->path)) {
                    Notification::make()
                        ->title('File tidak ditemukan di storage')
                        ->danger()
                        ->send();

                    return null;
                }

                return Storage::disk('public')->download(
                    $record->path,
                    self::downloadFilename($record),
                );
            });
    }

    protected static function downloadFilename(Media $record): string
    {
        $storedBasename = basename((string) $record->path);
        $extension = pathinfo($storedBasename, PATHINFO_EXTENSION);
        $displayName = trim((string) $record->filename);

        if ($displayName === '') {
            return $storedBasename;
        }

        if ($extension !== '' && strtolower(pathinfo($displayName, PATHINFO_EXTENSION)) !== strtolower($extension)) {
            return $displayName.'.'.$extension;
        }

        return $displayName;
    }
}
