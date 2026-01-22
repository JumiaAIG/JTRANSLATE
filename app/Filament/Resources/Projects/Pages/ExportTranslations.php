<?php

namespace App\Filament\Resources\Projects\Pages;

use App\Filament\Resources\Projects\ProjectResource;
use App\Models\ExportConfiguration;
use App\Models\KeyLabel;
use App\Models\KeyTranslations;
use App\Models\ProjectLanguages;
use Filament\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Schemas\Schema;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Support\Colors\Color;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExportTranslations extends Page implements HasSchemas
{
    use InteractsWithSchemas;
    use InteractsWithRecord;

    protected static string $resource = ProjectResource::class;

    protected string $view = 'filament.resources.project-resource.pages.export-translations';

    public ?array $data = [];

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);

        $this->form->fill([
            'format' => $this->record->default_export_format ?? 'json',
            'languages' => [],
            'status_filter' => [],
            'labels' => [],
            'include_empty' => false,
        ]);
    }

    public function getBreadcrumbs(): array
    {
        return [
            ProjectResource::getUrl() => 'Projects',
            $this->record->name,
            'Export',
        ];
    }

    public function form(Schema $schema): Schema
    {
        $languages = ProjectLanguages::where('project_id', $this->record->id)
            ->with('locale')
            ->get()
            ->mapWithKeys(function ($lang) {
                return [$lang->id => $lang->display_name];
            })
            ->toArray();

        $labels = KeyLabel::where('project_id', $this->record->id)
            ->pluck('name', 'id')
            ->toArray();

        return $schema
            ->components([
                Section::make('Export Format')
                    ->schema([
                        Select::make('format')
                            ->label('Output Format')
                            ->options(ExportConfiguration::FORMATS)
                            ->native(false)
                            ->required(),
                    ]),

                Section::make('Languages')
                    ->description('Select which languages to export. Leave empty to export all.')
                    ->schema([
                        CheckboxList::make('languages')
                            ->label('')
                            ->options($languages)
                            ->columns(3),
                    ]),

                Section::make('Filters')
                    ->description('Optionally filter which translations to include.')
                    ->schema([
                        CheckboxList::make('status_filter')
                            ->label('Translation Status')
                            ->options(KeyTranslations::STATUSES)
                            ->columns(4),
                        CheckboxList::make('labels')
                            ->label('Labels')
                            ->options($labels)
                            ->columns(3)
                            ->visible(fn () => count($labels) > 0),
                        Toggle::make('include_empty')
                            ->label('Include untranslated keys')
                            ->helperText('Include keys that do not have a translation for the selected language(s)'),
                    ]),
            ])
            ->statePath('data');
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('back')
                ->color(Color::Neutral)
                ->url(ProjectResource::getUrl()),
        ];
    }

    protected function getFormActions(): array
    {
        return [
            Action::make('export')
                ->label('Export Translations')
                ->icon('heroicon-o-arrow-down-tray')
                ->action('export'),
        ];
    }

    public function export(): StreamedResponse
    {
        $data = $this->form->getState();
        $format = $data['format'];
        $languageIds = ! empty($data['languages']) ? $data['languages'] : null;
        $statusFilter = ! empty($data['status_filter']) ? $data['status_filter'] : null;
        $labelIds = ! empty($data['labels']) ? $data['labels'] : null;
        $includeEmpty = $data['include_empty'] ?? false;

        // Build the export data
        $exportData = $this->buildExportData($languageIds, $statusFilter, $labelIds, $includeEmpty);

        // Determine filename
        $filename = $this->record->name . '_translations_' . now()->format('Y-m-d_His');

        return match ($format) {
            'json' => $this->exportJson($exportData, $filename),
            'php' => $this->exportPhp($exportData, $filename),
            'xml' => $this->exportXml($exportData, $filename),
            default => $this->exportJson($exportData, $filename),
        };
    }

    private function buildExportData(?array $languageIds, ?array $statusFilter, ?array $labelIds, bool $includeEmpty): array
    {
        $query = ProjectLanguages::query()
            ->where('project_id', $this->record->id)
            ->with(['locale', 'translations.key']);

        if ($languageIds) {
            $query->whereIn('id', $languageIds);
        }

        $languages = $query->get();
        $exportData = [];

        foreach ($languages as $language) {
            $localeCode = $language->locale_code;

            $translationsQuery = $language->translations()->with('key');

            if ($statusFilter) {
                $translationsQuery->whereIn('status', $statusFilter);
            }

            if ($labelIds) {
                $translationsQuery->whereHas('key.labels', function ($q) use ($labelIds) {
                    $q->whereIn('key_labels.id', $labelIds);
                });
            }

            $translations = $translationsQuery->get();

            $exportData[$localeCode] = [];
            foreach ($translations as $translation) {
                if (! $includeEmpty && empty($translation->translation)) {
                    continue;
                }
                $exportData[$localeCode][$translation->key->key] = $translation->translation ?? '';
            }
        }

        return $exportData;
    }

    private function exportJson(array $data, string $filename): StreamedResponse
    {
        return response()->streamDownload(function () use ($data) {
            echo json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        }, $filename . '.json', [
            'Content-Type' => 'application/json',
        ]);
    }

    private function exportPhp(array $data, string $filename): StreamedResponse
    {
        return response()->streamDownload(function () use ($data) {
            echo "<?php\n\nreturn " . var_export($data, true) . ";\n";
        }, $filename . '.php', [
            'Content-Type' => 'application/x-php',
        ]);
    }

    private function exportXml(array $data, string $filename): StreamedResponse
    {
        return response()->streamDownload(function () use ($data) {
            $xml = new \SimpleXMLElement('<?xml version="1.0" encoding="UTF-8"?><translations/>');

            foreach ($data as $locale => $translations) {
                $langNode = $xml->addChild('language');
                $langNode->addAttribute('code', $locale);

                foreach ($translations as $key => $value) {
                    $entry = $langNode->addChild('entry');
                    $entry->addAttribute('key', $key);
                    $entry->addChild('value', htmlspecialchars($value));
                }
            }

            echo $xml->asXML();
        }, $filename . '.xml', [
            'Content-Type' => 'application/xml',
        ]);
    }
}
