<?php
declare(strict_types=1);

/**
 * Service for user business logic.
 *
 * Orchestrates Domain_User, Repository_UserRepository, and other services.
 * No direct DAO access, no cross-model dependencies.
 */
class Service_UserService
{
    private Repository_UserRepository $userRepository;
    private Repository_PageRepository $pageRepository;

    public function __construct()
    {
        $this->userRepository = new Repository_UserRepository();
        $this->pageRepository = new Repository_PageRepository();
    }

    public function getUser(int $id): ?Domain_User
    {
        return $this->userRepository->findById($id);
    }

    public function getUserByEmail(string $email): ?Domain_User
    {
        return $this->userRepository->findByEmail($email);
    }

    public function saveUser(Domain_User $user): void
    {
        $this->userRepository->save($user);
    }

    /**
     * @return Domain_Page[]
     */
    public function getUserPages(int $userId, int $limit = 20, int $offset = 0): array
    {
        return $this->pageRepository->findByAuthorId($userId, $limit, $offset);
    }

    public function changeRole(int $userId, int $newRole): void
    {
        $user = $this->userRepository->findById($userId);
        if ($user === null) {
            throw new RuntimeException("User not found: $userId");
        }
        $user->role = $newRole;
        $this->userRepository->save($user);
    }

    public function banUser(int $userId): void
    {
        $user = $this->userRepository->findById($userId);
        if ($user === null) {
            throw new RuntimeException("User not found: $userId");
        }
        $user->status = Domain_User::STATUS_BANNED;
        $this->userRepository->save($user);
    }

    public function unbanUser(int $userId): void
    {
        $user = $this->userRepository->findById($userId);
        if ($user === null) {
            throw new RuntimeException("User not found: $userId");
        }
        $user->status = Domain_User::STATUS_NORMAL;
        $this->userRepository->save($user);
    }
}