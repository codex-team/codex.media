<?php
declare(strict_types=1);

/**
 * Service for file business logic.
 *
 * Orchestrates Domain_File and Repository_FileRepository.
 * No direct DAO access, no cross-model dependencies.
 */
class Service_FileService
{
    private Repository_FileRepository $fileRepository;

    public function __construct()
    {
        $this->fileRepository = new Repository_FileRepository();
    }

    public function getFile(int $id): ?Domain_File
    {
        return $this->fileRepository->findById($id);
    }

    public function getFileByHash(string $hashHex): ?Domain_File
    {
        return $this->fileRepository->findByHashHex($hashHex);
    }

    public function saveFile(Domain_File $file): int
    {
        return $this->fileRepository->save($file);
    }

    public function deleteFile(int $id): void
    {
        $this->fileRepository->delete($id);
    }
}