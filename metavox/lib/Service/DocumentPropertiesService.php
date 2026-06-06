<?php

declare(strict_types=1);

namespace OCA\MetaVox\Service;

use OCA\MetaVox\AppInfo\Application;
use OCP\Files\File;
use OCP\Files\Node;
use OCP\IAppConfig;
use Psr\Log\LoggerInterface;

/**
 * Service for synchronizing MetaVox metadata with document properties.
 *
 * Writes MetaVox field values as custom properties into ODF (meta.xml)
 * and OOXML (docProps/custom.xml) documents, making metadata portable
 * and readable by any office application without vendor lock-in.
 */
class DocumentPropertiesService {

	private const ODF_EXTENSIONS = ['odt', 'ods', 'odp', 'odg', 'odf'];
	private const OOXML_EXTENSIONS = ['docx', 'xlsx', 'pptx'];

	private const ODF_META_PATH = 'meta.xml';
	private const OOXML_CUSTOM_PATH = 'docProps/custom.xml';

	private const META_NS = 'urn:oasis:names:tc:opendocument:xmlns:meta:1.0';
	private const OFFICE_NS = 'urn:oasis:names:tc:opendocument:xmlns:office:1.0';

	/** MetaVox field type -> ODF value-type */
	private const ODF_TYPE_MAP = [
		'text' => 'string',
		'textarea' => 'string',
		'number' => 'float',
		'date' => 'date',
		'checkbox' => 'boolean',
		'select' => 'string',
		'multiselect' => 'string',
		'url' => 'string',
		'usergroup' => 'string',
		'filelink' => 'string',
	];

	/** MetaVox field type -> OOXML vt: type */
	private const OOXML_TYPE_MAP = [
		'text' => 'lpwstr',
		'textarea' => 'lpwstr',
		'number' => 'r8',
		'date' => 'filetime',
		'checkbox' => 'bool',
		'select' => 'lpwstr',
		'multiselect' => 'lpwstr',
		'url' => 'lpwstr',
		'usergroup' => 'lpwstr',
		'filelink' => 'lpwstr',
	];

	public function __construct(
		private readonly FieldService $fieldService,
		private readonly IAppConfig $appConfig,
		private readonly LoggerInterface $logger,
	) {
	}

	/**
	 * Check if document properties sync is enabled.
	 */
	public function isEnabled(): bool {
		return $this->appConfig->getValueString(Application::APP_ID, 'sync_document_properties', 'no') === 'yes';
	}

	/**
	 * Sync MetaVox metadata into document properties for a given file.
	 */
	public function syncToDocument(File $file, int $groupfolderId): bool {
		if (!$this->isEnabled()) {
			return false;
		}

		$extension = strtolower(pathinfo($file->getName(), PATHINFO_EXTENSION));

		if (in_array($extension, self::ODF_EXTENSIONS, true)) {
			return $this->syncToOdf($file, $groupfolderId);
		}

		if (in_array($extension, self::OOXML_EXTENSIONS, true)) {
			return $this->syncToOoxml($file, $groupfolderId);
		}

		return false;
	}

	/**
	 * Write MetaVox metadata into ODF meta.xml as user-defined properties.
	 */
	private function syncToOdf(File $file, int $groupfolderId): bool {
		try {
			$metadata = $this->getFileMetadataWithValues($file->getId(), $groupfolderId);
			if (empty($metadata)) {
				return false;
			}

			$content = $file->getContent();
			$tmpFile = $this->createTempFile($content);
			if ($tmpFile === null) {
				return false;
			}

			try {
				$zip = new \ZipArchive();
				if ($zip->open($tmpFile) !== true) {
					$this->logger->warning('MetaVox: Cannot open ODF file as ZIP', ['file' => $file->getName()]);
					return false;
				}

				$metaXml = $zip->getFromName(self::ODF_META_PATH);
				if ($metaXml === false) {
					$this->logger->warning('MetaVox: No meta.xml in ODF file', ['file' => $file->getName()]);
					$zip->close();
					return false;
				}

				$updatedXml = $this->updateOdfMeta($metaXml, $metadata);
				if ($updatedXml === null) {
					$zip->close();
					return false;
				}

				$zip->addFromString(self::ODF_META_PATH, $updatedXml);
				$zip->close();

				$file->putContent(file_get_contents($tmpFile));

				$this->logger->debug('MetaVox: ODF properties synced', [
					'file' => $file->getName(),
					'fields' => count($metadata),
				]);

				return true;
			} finally {
				@unlink($tmpFile);
			}
		} catch (\Exception $e) {
			$this->logger->error('MetaVox: ODF sync failed', [
				'file' => $file->getName(),
				'exception' => $e,
			]);
			return false;
		}
	}

	/**
	 * Write MetaVox metadata into OOXML docProps/custom.xml.
	 */
	private function syncToOoxml(File $file, int $groupfolderId): bool {
		try {
			$metadata = $this->getFileMetadataWithValues($file->getId(), $groupfolderId);
			if (empty($metadata)) {
				return false;
			}

			$content = $file->getContent();
			$tmpFile = $this->createTempFile($content);
			if ($tmpFile === null) {
				return false;
			}

			try {
				$zip = new \ZipArchive();
				if ($zip->open($tmpFile) !== true) {
					$this->logger->warning('MetaVox: Cannot open OOXML file as ZIP', ['file' => $file->getName()]);
					return false;
				}

				$customXml = $zip->getFromName(self::OOXML_CUSTOM_PATH);
				$updatedXml = $this->updateOoxmlCustom($customXml ?: null, $metadata);

				if ($updatedXml === null) {
					$zip->close();
					return false;
				}

				$zip->addFromString(self::OOXML_CUSTOM_PATH, $updatedXml);

				// Ensure docProps/custom.xml is in [Content_Types].xml
				$this->ensureOoxmlContentType($zip);

				$zip->close();

				$file->putContent(file_get_contents($tmpFile));

				$this->logger->debug('MetaVox: OOXML properties synced', [
					'file' => $file->getName(),
					'fields' => count($metadata),
				]);

				return true;
			} finally {
				@unlink($tmpFile);
			}
		} catch (\Exception $e) {
			$this->logger->error('MetaVox: OOXML sync failed', [
				'file' => $file->getName(),
				'exception' => $e,
			]);
			return false;
		}
	}

	/**
	 * Update ODF meta.xml with MetaVox user-defined properties.
	 *
	 * Preserves existing user-defined properties that don't have a metavox: prefix,
	 * and adds/updates MetaVox fields with the metavox: namespace prefix.
	 */
	private function updateOdfMeta(string $metaXml, array $metadata): ?string {
		try {
			$doc = new \DOMDocument('1.0', 'UTF-8');
			$doc->preserveWhiteSpace = true;
			$doc->formatOutput = true;

			if (!$doc->loadXML($metaXml)) {
				$this->logger->warning('MetaVox: Failed to parse ODF meta.xml');
				return null;
			}

			$xpath = new \DOMXPath($doc);
			$xpath->registerNamespace('office', self::OFFICE_NS);
			$xpath->registerNamespace('meta', self::META_NS);

			// Find or create the <office:meta> element
			$metaElements = $xpath->query('//office:document-meta/office:meta');
			if ($metaElements === false || $metaElements->length === 0) {
				$this->logger->warning('MetaVox: No office:meta element in ODF meta.xml');
				return null;
			}
			$officeMeta = $metaElements->item(0);

			// Remove existing metavox: prefixed user-defined properties
			$existing = $xpath->query('//office:meta/meta:user-defined[starts-with(@meta:name, "metavox:")]');
			if ($existing !== false) {
				foreach ($existing as $node) {
					$officeMeta->removeChild($node);
				}
			}

			// Add MetaVox metadata as user-defined properties
			foreach ($metadata as $field) {
				if ($field['value'] === null || $field['value'] === '') {
					continue;
				}

				$odfType = self::ODF_TYPE_MAP[$field['field_type']] ?? 'string';
				$formattedValue = $this->formatOdfValue($field['value'], $field['field_type']);

				$elem = $doc->createElementNS(self::META_NS, 'meta:user-defined');
				$elem->setAttribute('meta:name', 'metavox:' . $field['field_name']);
				$elem->setAttribute('meta:value-type', $odfType);
				$elem->textContent = $formattedValue;

				$officeMeta->appendChild($elem);
			}

			return $doc->saveXML();
		} catch (\Exception $e) {
			$this->logger->error('MetaVox: ODF meta.xml update failed', ['exception' => $e]);
			return null;
		}
	}

	/**
	 * Update or create OOXML docProps/custom.xml with MetaVox properties.
	 */
	private function updateOoxmlCustom(?string $customXml, array $metadata): ?string {
		try {
			$vtNs = 'http://schemas.openxmlformats.org/officeDocument/2006/docPropsVTypes';
			$customNs = 'http://schemas.openxmlformats.org/officeDocument/2006/custom-properties';

			$doc = new \DOMDocument('1.0', 'UTF-8');
			$doc->formatOutput = true;

			if ($customXml !== null) {
				if (!$doc->loadXML($customXml)) {
					$this->logger->warning('MetaVox: Failed to parse OOXML custom.xml');
					return null;
				}
			} else {
				// Create new custom.xml
				$doc->loadXML('<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
					. '<Properties xmlns="' . $customNs . '"'
					. ' xmlns:vt="' . $vtNs . '"/>'
				);
			}

			$root = $doc->documentElement;
			$xpath = new \DOMXPath($doc);
			$xpath->registerNamespace('cp', $customNs);
			$xpath->registerNamespace('vt', $vtNs);

			// Remove existing metavox: properties
			$existing = $xpath->query('//cp:Properties/cp:property[starts-with(@name, "metavox:")]');
			if ($existing !== false) {
				foreach ($existing as $node) {
					$root->removeChild($node);
				}
			}

			// Determine next pid (property ID)
			$maxPid = 1;
			$allProperties = $xpath->query('//cp:Properties/cp:property');
			if ($allProperties !== false) {
				foreach ($allProperties as $prop) {
					$pid = (int)$prop->getAttribute('pid');
					if ($pid > $maxPid) {
						$maxPid = $pid;
					}
				}
			}

			$fmtid = '{D5CDD505-2E9C-101B-9397-08002B2CF9AE}';

			foreach ($metadata as $field) {
				if ($field['value'] === null || $field['value'] === '') {
					continue;
				}

				$maxPid++;
				$vtType = self::OOXML_TYPE_MAP[$field['field_type']] ?? 'lpwstr';
				$formattedValue = $this->formatOoxmlValue($field['value'], $field['field_type']);

				$property = $doc->createElementNS($customNs, 'property');
				$property->setAttribute('fmtid', $fmtid);
				$property->setAttribute('pid', (string)$maxPid);
				$property->setAttribute('name', 'metavox:' . $field['field_name']);

				$valueElem = $doc->createElementNS($vtNs, 'vt:' . $vtType);
				$valueElem->textContent = $formattedValue;
				$property->appendChild($valueElem);

				$root->appendChild($property);
			}

			return $doc->saveXML();
		} catch (\Exception $e) {
			$this->logger->error('MetaVox: OOXML custom.xml update failed', ['exception' => $e]);
			return null;
		}
	}

	/**
	 * Ensure docProps/custom.xml is registered in [Content_Types].xml for OOXML.
	 */
	private function ensureOoxmlContentType(\ZipArchive $zip): void {
		$contentTypesXml = $zip->getFromName('[Content_Types].xml');
		if ($contentTypesXml === false) {
			return;
		}

		// Check if custom properties content type already exists
		if (str_contains($contentTypesXml, 'docProps/custom.xml')) {
			return;
		}

		$doc = new \DOMDocument();
		if (!$doc->loadXML($contentTypesXml)) {
			return;
		}

		$typesNs = 'http://schemas.openxmlformats.org/package/2006/content-types';
		$override = $doc->createElementNS($typesNs, 'Override');
		$override->setAttribute('PartName', '/docProps/custom.xml');
		$override->setAttribute('ContentType', 'application/vnd.openxmlformats-officedocument.custom-properties+xml');
		$doc->documentElement->appendChild($override);

		$zip->addFromString('[Content_Types].xml', $doc->saveXML());
	}

	/**
	 * Format a MetaVox value for ODF meta.xml.
	 */
	private function formatOdfValue(string $value, string $fieldType): string {
		return match ($fieldType) {
			'checkbox' => $value === '1' || $value === 'true' ? 'true' : 'false',
			'date' => $this->formatIsoDate($value),
			'multiselect' => $this->formatMultiselect($value),
			default => $value,
		};
	}

	/**
	 * Format a MetaVox value for OOXML custom.xml.
	 */
	private function formatOoxmlValue(string $value, string $fieldType): string {
		return match ($fieldType) {
			'checkbox' => $value === '1' || $value === 'true' ? 'true' : 'false',
			'date' => $this->formatIsoDateTime($value),
			'multiselect' => $this->formatMultiselect($value),
			default => $value,
		};
	}

	/**
	 * Format a date value as ISO 8601 date (YYYY-MM-DD).
	 */
	private function formatIsoDate(string $value): string {
		$ts = strtotime($value);
		if ($ts === false) {
			return $value;
		}
		return date('Y-m-d', $ts);
	}

	/**
	 * Format a date value as ISO 8601 datetime for OOXML filetime.
	 */
	private function formatIsoDateTime(string $value): string {
		$ts = strtotime($value);
		if ($ts === false) {
			return $value;
		}
		return date('Y-m-d\TH:i:s\Z', $ts);
	}

	/**
	 * Format a multiselect JSON array as semicolon-hash-separated string.
	 */
	private function formatMultiselect(string $value): string {
		$decoded = json_decode($value, true);
		if (is_array($decoded)) {
			return implode(';#', $decoded);
		}
		return $value;
	}

	/**
	 * Get metadata with values for a file, filtering out empty fields.
	 */
	private function getFileMetadataWithValues(int $fileId, int $groupfolderId): array {
		$metadata = $this->fieldService->getGroupfolderFileMetadata($groupfolderId, $fileId);

		return array_filter($metadata, function (array $field) {
			return $field['value'] !== null && $field['value'] !== '' && $field['value'] !== 'null';
		});
	}

	/**
	 * Write file content to a temp file and return its path.
	 */
	private function createTempFile(string $content): ?string {
		$tmpFile = tempnam(sys_get_temp_dir(), 'metavox_docprops_');
		if ($tmpFile === false) {
			$this->logger->error('MetaVox: Failed to create temp file for document properties sync');
			return null;
		}

		if (file_put_contents($tmpFile, $content) === false) {
			@unlink($tmpFile);
			return null;
		}

		return $tmpFile;
	}
}
