<?php

declare(strict_types=1);

namespace OCA\MetaVox\BackgroundJobs;

use OCA\MetaVox\Service\DocumentPropertiesService;
use OCP\AppFramework\Utility\ITimeFactory;
use OCP\BackgroundJob\QueuedJob;
use OCP\Files\IRootFolder;
use OCP\Files\File;
use OCP\Files\NotFoundException;
use Psr\Log\LoggerInterface;

/**
 * Background job that syncs MetaVox metadata into document properties (ODF/OOXML).
 *
 * Queued after metadata changes to avoid synchronous ZIP manipulation during saves.
 * Each job processes one file at a time.
 */
class SyncDocumentPropertiesJob extends QueuedJob {

	public function __construct(
		ITimeFactory $time,
		private readonly DocumentPropertiesService $documentPropertiesService,
		private readonly IRootFolder $rootFolder,
		private readonly LoggerInterface $logger,
	) {
		parent::__construct($time);
	}

	/**
	 * @param array{file_id?: int|null, groupfolder_id?: int|null} $argument
	 */
	protected function run(mixed $argument): void {
		$fileId = $argument['file_id'] ?? null;
		$groupfolderId = $argument['groupfolder_id'] ?? null;

		if ($fileId === null || $groupfolderId === null) {
			$this->logger->warning('MetaVox: SyncDocumentPropertiesJob called without file_id or groupfolder_id');
			return;
		}

		if (!$this->documentPropertiesService->isEnabled()) {
			return;
		}

		try {
			$nodes = $this->rootFolder->getById((int)$fileId);
			if (empty($nodes)) {
				$this->logger->debug('MetaVox: File not found for document properties sync', [
					'file_id' => $fileId,
				]);
				return;
			}

			$node = $nodes[0];
			if (!($node instanceof File)) {
				return;
			}

			$result = $this->documentPropertiesService->syncToDocument($node, (int)$groupfolderId);

			$this->logger->debug('MetaVox: Document properties sync ' . ($result ? 'completed' : 'skipped'), [
				'file_id' => $fileId,
				'groupfolder_id' => $groupfolderId,
				'file' => $node->getName(),
			]);
		} catch (\Exception $e) {
			$this->logger->error('MetaVox: SyncDocumentPropertiesJob failed', [
				'file_id' => $fileId,
				'groupfolder_id' => $groupfolderId,
				'exception' => $e,
			]);
		}
	}
}
