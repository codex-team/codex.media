<?php
declare(strict_types=1);

/**
 * Service for page business logic.
 *
 * Orchestrates Domain_Page, Repository_PageRepository, and other services.
 * No direct DAO access, no cross-model dependencies.
 */
class Service_PageService
{
    private Repository_PageRepository $pageRepository;
    private Repository_UserRepository $userRepository;
    private Repository_CommentRepository $commentRepository;

    public function __construct()
    {
        $this->pageRepository = new Repository_PageRepository();
        $this->userRepository = new Repository_UserRepository();
        $this->commentRepository = new Repository_CommentRepository();
    }

    public function getPage(int $id): ?Domain_Page
    {
        $page = $this->pageRepository->findById($id);
        if ($page === null) {
            return null;
        }

        // Load author
        if ($page->author_id !== null) {
            $page->author = $this->userRepository->findById($page->author_id);
        }

        // Load parent
        if ($page->parent_id !== null) {
            $page->parent = $this->pageRepository->findById($page->parent_id);
        }

        // Load owner
        if ($page->owner_id !== null) {
            $page->owner = $this->userRepository->findById($page->owner_id);
        }

        return $page;
    }

    /**
     * @return Domain_Page[]
     */
    public function getPagesByAuthor(int $authorId, int $limit = 20, int $offset = 0): array
    {
        return $this->pageRepository->findByAuthorId($authorId, $limit, $offset);
    }

    /**
     * @return Domain_Page[]
     */
    public function getPagesByType(int $type, int $limit = 20, int $offset = 0): array
    {
        return $this->pageRepository->findByType($type, $limit, $offset);
    }

    /**
     * @return Domain_Page[]
     */
    public function getChildren(int $parentId): array
    {
        $children = $this->pageRepository->findByParentId($parentId);
        foreach ($children as $child) {
            if ($child->author_id !== null) {
                $child->author = $this->userRepository->findById($child->author_id);
            }
        }
        return $children;
    }

    public function savePage(Domain_Page $page): void
    {
        $this->pageRepository->save($page);
    }

    public function deletePage(int $id): void
    {
        $this->pageRepository->delete($id);
    }

    /**
     * @return Domain_Comment[]
     */
    public function getComments(int $pageId, int $limit = 50, int $offset = 0): array
    {
        $comments = $this->commentRepository->findByPageId($pageId, $limit, $offset);
        foreach ($comments as $comment) {
            if ($comment->author_id !== null) {
                $comment->author = $this->userRepository->findById($comment->author_id);
            }
        }
        return $comments;
    }
}