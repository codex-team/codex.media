<?php defined('SYSPATH') or die('No Direct Script Access');

/**
 * Model_Comment - Backward-compatible facade over Domain_Comment + Service_CommentService.
 *
 * This class preserves the old API for controllers and views while delegating
 * to the new clean architecture underneath.
 */
class Model_Comment extends Model_preDispatch
{
    public $id = 0;
    public $author = null;
    public $text = '';
    public $page_id = 0;
    public $root_id = 0;
    public $parent_id = 0;
    public $parent_comment = null;
    public $dt_create = null;
    public $is_removed = 0;

    /** @var Model_Page|null Page this comment belongs to */
    public $page = null;

    const USER_COMMENTS_LIMIT_PER_PAGE = 7; # Must be > 1

    private ?Domain_Comment $domainComment = null;
    private Service_CommentService $commentService;

    public function __construct($id = 0)
    {
        $this->commentService = new Service_CommentService();

        if ($id) {
            $this->loadFromDomain($id);
        }
    }

    /**
     * Load comment from domain layer and populate facade properties.
     */
    private function loadFromDomain(int $id): void
    {
        $domainComment = $this->commentService->getComment($id);
        if ($domainComment === null) {
            return;
        }

        $this->domainComment = $domainComment;
        $this->id = $domainComment->id;
        $this->text = $domainComment->text;
        $this->page_id = $domainComment->page_id;
        $this->root_id = $domainComment->root_id;
        $this->parent_id = $domainComment->parent_id;
        $this->dt_create = $domainComment->dt_create;
        $this->is_removed = $domainComment->is_removed ? 1 : 0;

        // Load author
        if ($domainComment->author !== null) {
            $this->author = new Model_User($domainComment->author->id);
        }

        // Load parent comment
        if ($domainComment->parent_comment !== null) {
            $this->parent_comment = new Model_Comment($domainComment->parent_comment->id);
        }
    }

    /**
     * Возвращает комментарий с указанным id из БД.
     * Иначе возвращает пустой комментарий с id = 0.
     *
     * @param mixed $id
     */
    public static function get($id = 0)
    {
        $comment_row = Dao_Comments::select()
            ->where('id', '=', $id)
            ->limit(1)
            ->cached(Date::MINUTE * 5, 'comment:' . $id)
            ->execute();

        $model = new Model_Comment();

        return $model->fillByRow($comment_row);
    }

    /**
     * Заполняет объект строкой из БД.
     *
     * @param mixed $comment_row
     */
    private function fillByRow($comment_row)
    {
        if (!empty($comment_row['id'])) {
            $this->id = $comment_row['id'];
            $this->author = new Model_User($comment_row['user_id']);
            $this->text = $comment_row['text'];
            $this->page_id = $comment_row['page_id'];
            $this->root_id = $comment_row['root_id'];
            $this->parent_id = $comment_row['parent_id'];
            $this->dt_create = $comment_row['dt_create'];
            $this->is_removed = $comment_row['is_removed'];
            $this->page = new Model_Page($this->page_id);
        }

        return $this;
    }

    /**
     * Добавляет комментарий в БД.
     */
    public function insert()
    {
        $idAndRowAffected = Dao_Comments::insert()
            ->set('user_id', $this->author->id)
            ->set('text', $this->text)
            ->set('page_id', $this->page_id)
            ->set('root_id', $this->root_id)
            ->set('parent_id', $this->parent_comment ? $this->parent_comment->id : 0)
            ->clearcache('comments_page:' . $this->page_id, ['comments:by:page:' . $this->page_id])
            ->execute();

        if ($this->root_id == 0) {
            Dao_Comments::update()
                ->where('id', '=', $idAndRowAffected)
                ->set('root_id', $idAndRowAffected)
                ->execute();
        }

        return $idAndRowAffected;
    }

    public static function getCommentsByPageId($page_id)
    {
        $comment_rows = Dao_Comments::select()
            ->where('page_id', '=', $page_id)
            ->where('is_removed', '=', 0)
            ->order_by('id', 'ASC')
            ->cached(Date::MINUTE * 5, 'comments_page:' . $page_id, ['comments:by:page:' . $page_id])
            ->execute();

        return self::rowsToModels($comment_rows, true);
    }

    public static function getCommentsByUserId($user_id, $offset = 0, $count = 0)
    {
        $comment_rows = Dao_Comments::select()
            ->where('user_id', '=', $user_id)
            ->where('is_removed', '=', 0)
            ->order_by('id', 'DESC')
            ->offset($offset);

        if ($count) {
            $comment_rows->limit($count);
        }

        $comment_rows = $comment_rows->execute();

        $models = self::rowsToModels($comment_rows, true);

        return $models;
    }

    /**
     * Получает родительский комментарий из списка всех комментариев по переданному parent_id
     *
     * @var $allComments массив комментариев, где проводится поиск
     * @var $parent_id   id родительского комментария
     *
     * @param mixed $allComments
     * @param mixed $parent_id
     */
    private static function getParentForCommentFromCommentsArray($allComments, $parent_id)
    {
        $parent = [];

        foreach ($allComments as $parent_row) {
            if ($parent_id == $parent_row['id']) {
                $parent = new Model_Comment;

                return $parent->fillByRow($parent_row);
            }
        }

        return false;
    }

    /**
     * Возвращает массив моделей комментариев
     *
     * @var $comment_rows
     * @var $add_parent   (boolean) добавлять ли в модели информацию о родительских комментариях
     *
     * @param mixed $comment_rows
     * @param mixed $add_parent
     */
    private static function rowsToModels($comment_rows, $add_parent = false)
    {
        $comments = [];

        if ($comment_rows) {
            foreach ($comment_rows as $comment_row) {
                $comment = new Model_Comment();

                $comment->fillByRow($comment_row);

                /* добавление информации о родительском комментарии */
                if ($add_parent) {
                    $parent = [];
                    $parent = self::getParentForCommentFromCommentsArray($comment_rows, $comment_row['parent_id']);
                    $comment->parent_comment = $parent;
                }

                array_push($comments, $comment);
            }
        }

        return $comments;
    }

    /**
     * Получаем массив моделей подкомментариев
     */
    public function getSubcomments()
    {
        $subcomments = Dao_Comments::select()
            ->where('parent_id', '=', $this->id)
            ->where('is_removed', '=', 0)
            ->order_by('id', 'ASC')
            ->execute();

        return self::rowsToModels($subcomments);
    }

    /**
     * Удаляет комментарий и все его подкомментарии
     *
     * @param mixed $with_subcomments
     */
    public function delete($with_subcomments = false)
    {
        /* удалить сам комментарий */
        Dao_Comments::update()
            ->where('id', '=', $this->id)
            ->set('is_removed', 1)
            ->clearcache('comments_page:' . $this->page_id, ['comments:by:page:' . $this->page_id])
            ->execute();

        /* удалить подкомментарии */
        if ($with_subcomments) {
            $subcomments = $this->getSubcomments();

            foreach ($subcomments as $subcomment) {
                $subcomment->delete(true);
            }
        }
    }
}
