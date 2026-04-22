<?php

namespace App\Filament\Resources\BlogTags\Tables;

use App\Filament\Resources\BlogPosts\Tables\BlogPostsTable;
use App\Models\BlogCategory;
use App\Models\BlogTag;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class BlogTagsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->deferFilters(false)
            ->modifyQueryUsing(fn (Builder $query) => $query->with('categories'))
            ->columns([
                TextColumn::make('name')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('categories')
                    ->label('Categories')
                    ->badge()
                    ->placeholder('—')
                    ->getStateUsing(fn (BlogTag $record): array => $record->categories->all())
                    ->formatStateUsing(fn (mixed $state): string => $state instanceof BlogCategory ? $state->name : '')
                    ->color(function (mixed $state): string {
                        if (! $state instanceof BlogCategory) {
                            return 'teal';
                        }

                        /** @var mixed $accent */
                        $accent = $state->accent;

                        return BlogPostsTable::accentBadgeColors()[is_string($accent) ? $accent : 'primary'] ?? 'teal';
                    }),
                TextColumn::make('slug')
                    ->sortable(),
                TextColumn::make('updated_at')
                    ->since()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('categories')
                    ->label('Category')
                    ->relationship('categories', 'name')
                    ->preload()
                    ->multiple(),
                Filter::make('uncategorized')
                    ->label('Uncategorized')
                    ->toggle()
                    ->query(fn (Builder $query): Builder => $query->whereDoesntHave('categories')),
            ])
            ->recordActions([
                ActionGroup::make([
                    ViewAction::make(),
                    EditAction::make(),
                    DeleteAction::make(),
                ])
                    ->iconButton()
                    ->icon(Heroicon::OutlinedEllipsisVertical),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
