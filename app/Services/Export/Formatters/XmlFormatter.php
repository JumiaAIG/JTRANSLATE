<?php

namespace App\Services\Export\Formatters;

use App\Services\Export\ExportResult;
use SimpleXMLElement;

class XmlFormatter implements FormatterInterface
{
    public function format(array $translations, array $options = []): ExportResult
    {
        $rootElement = $options['root_element'] ?? 'translations';
        $itemElement = $options['item_element'] ?? 'entry';

        $xml = new SimpleXMLElement("<?xml version=\"1.0\" encoding=\"UTF-8\"?><{$rootElement}/>");

        foreach ($translations as $key => $value) {
            $entry = $xml->addChild($itemElement);
            $entry->addAttribute('key', $key);
            // Use CDATA for values that might contain special characters
            $this->addCData($entry, 'value', $value);
        }

        // Format the output nicely
        $dom = dom_import_simplexml($xml)->ownerDocument;
        $dom->formatOutput = true;
        $content = $dom->saveXML();

        return new ExportResult(
            content: $content,
            contentType: $this->getContentType(),
            extension: $this->getExtension(),
            keyCount: count($translations),
            translationCount: count(array_filter($translations, fn ($v) => ! empty($v))),
        );
    }

    public function getFormat(): string
    {
        return 'xml';
    }

    public function getContentType(): string
    {
        return 'application/xml';
    }

    public function getExtension(): string
    {
        return 'xml';
    }

    /**
     * Add a CDATA section to an XML element
     */
    private function addCData(SimpleXMLElement $element, string $name, string $value): void
    {
        $child = $element->addChild($name);
        $node = dom_import_simplexml($child);
        $node->appendChild($node->ownerDocument->createCDATASection($value));
    }
}
