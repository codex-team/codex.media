<?php
declare(strict_types=1);

/**
 * Service for comment business logic.
 *
 * Orchestrates Domain_Comment, Repository_CommentRepository, and other services.
 * No direct DAO access, no cross-model dependencies.
 */
class Service_CommentService
{
    private Repository_CommentRepository $commentRepository;
    private Repository_UserRepository $userRepository;

    public function __construct()
    {
        $this->commentRepository = new Repository_CommentRepository();
        $this->userRepository = new Repository_UserRepository();
    }

    public function getComment(int $id): ?Domain_Comment
    {
        $comment = $this->commentRepository->findById($id);
        if ($comment === null) {
            return null;
        }

        // Load author
        if ($comment->user_id > 0) {
            $comment->author = $this->userRepository->findById($comment->user_id);
        }

        // Load parent comment
        if ($comment->parent_id > 0) {
            $comment->parent_comment = $this->commentRepository->findById($comment->parent_id);
        }

        return $comment;
    }

    /**
     * @return Domain_Comment[]
     */
    public function getCommentsByPage(int $pageId, int $limit = 50, int $offset = 0): array
    {
        $comments = $this->commentRepository->findByPageId($pageId, $limit, $offset);
        foreach ($comments as $comment) {
            if ($comment->user_id > 0) {
                $comment->author = $this->userRepository->findById($comment->user_id);
            }
        }
        return $comments;
    }

    /**
     * @return Domain_Comment[]
     */
    public function getCommentsByUser(int $userId, int $limit = 50, int $offset = 0): array
    {
        $comments = $this->commentRepository->findByUserId($userId, $limit, $offset);
        foreach ($comments as $comment) {
            if ($comment->user_id > 0) {
                $comment->author = $this->userRepository->findById($comment->user_id);
            }
        }
        return $comments;
    }

    public function saveComment(Domain_Comment $comment): int
    {
        return $this->commentRepository->save($comment);
    }

    public function deleteComment(int $id, int $pageId): void
    {
        $this->commentRepository->markRemoved($id, $pageId);
    }
}