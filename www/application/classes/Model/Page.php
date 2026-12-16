<?php defined('SYSPATH') or die('No direct script access.');

use EditorJS\EditorJS;

/**
 * Model_Page - Backward-compatible facade over Domain_Page + Service_PageService.
 *
 * This class preserves the old API for controllers and views while delegating
 * to the new clean architecture underneath.
 */
class Model_Page extends Model
{
    public $id = 0;
    public $status = 0;
    public $date = '';
    public $uri = '';
    public $author;
    public $id_parent = 0;
    public $type = self::PAGE;
    public $options = [];

    /**
     * Page cover URL
     *
     * @var null
     */
    public $cover = null;

    public $url = 0;

    public $rich_view = 0;
    public $dt_pin;
    public $isPinned = false;
    public $feed_key = '';

    public $isPageOnMain;

    public $title = '';
    /**
     * JSON with page data
     *
     * @var string
     */
    public $content = '';
    public $description = '';

    /**
     * Array of blocks classes
     *
     * @var array
     */
    public $blocks = [];

    public $parent = null;
    public $children = [];
    public $comments = [];

    public $commentsCount = 0;

    public $stats;
    public $views = 0;

    /** post_id in the public's wall or 0  */
    public $isPostedInVK = 0;

    /** Owner of page, user or community */
    public $owner = [];

    const STATUS_SHOWING_PAGE = 0;
    const STATUS_HIDDEN_PAGE = 1;
    const STATUS_REMOVED_PAGE = 2;

    const LIST_PAGES_NEWS = 1;
    const LIST_PAGES_TEACHERS = 2;
    const LIST_PAGES_USERS = 3;

    /**
     * Page types
     */
    const PAGE = 1;
    const BLOG = 2;
    const NEWS = 3;
    const COMMUNITY = 4;
    const EVENT = 5;

    /**
     * Type used for Page in elastic db
     */
    const ELASTIC_TYPE = 'page';
    /**
     * Field in elastic db used to store searchable page content: paragraphs, headings and lists
     */
    const ELASTIC_SEARCH_FIELD = 'text';

    private $modelCacheKey;
    private ?Domain_Page $domainPage = null;
    private Service_PageService $pageService;

    public function __construct($id = 0)
    {
        $this->pageService = new Service_PageService();

        if (!$id) {
            return;
        }

        $this->modelCacheKey = Arr::get($_SERVER, 'DOMAIN', 'codex.media') . ':model:page:' . $id;

        $this->loadFromDomain($id);
    }

    /**
     * Load page from domain layer and populate facade properties.
     */
    private function loadFromDomain(int $id): void
    {
        $domainPage = $this->pageService->getPage($id);
        if ($domainPage === null) {
            return;
        }

        $this->domainPage = $domainPage;
        $this->id = $domainPage->id;
        $this->status = $domainPage->status;
        $this->title = $domainPage->title;
        $this->content = $domainPage->content;
        $this->cover = $domainPage->cover;
        $this->type = $domainPage->type;
        $this->id_parent = $domainPage->parent_id ?? 0;
        $this->isPinned = $domainPage->is_pinned;

        // Load author
        if ($domainPage->author !== null) {
            $this->author = new Model_User($domainPage->author->id);
        }

        // Load parent
        if ($domainPage->parent !== null) {
            $this->parent = new Model_Page($domainPage->parent->id);
        }

        // Load owner
        if ($domainPage->owner !== null) {
            $this->owner = [
                'name' => $domainPage->owner->name,
                'photo' => $domainPage->owner->photo,
                'url' => '/user/' . $domainPage->owner->id,
            ];
        }

        // Compute derived properties
        $this->uri = $this->getPageUri();
        $this->url = '/p/' . $this->id . ($this->uri ? '/' . $this->uri : '');
        $this->isPageOnMain = $this->isPageOnMain();
        $this->commentsCount = $this->getCommentsCount();
        $this->getPageOptions();

        // Stats
        $this->stats = new Model_Stats(Model_Stats::PAGE_VIEWS, $this->id);
        $this->views = $this->stats->get();

        // Content validation and blocks
        if ($this->id) {
            $this->content = $this->validateContent();
            $this->blocks = $this->getBlocks();
            $this->description = $this->getDescription();
        }
    }

    public function get($id = 0)
    {
        $pageRow = Dao_Pages::select()
                            ->where('id', '=', $id)
                            ->limit(1)
                            ->cached(Date::MINUTE * 5, 'page:' . $id)
                            ->execute();

        return self::fillByRow($pageRow);
    }

    private function fillByRow($page_row)
    {
        if (!empty($page_row)) {
            foreach ($page_row as $field => $value) {
                if (property_exists($this, $field)) {
                    $this->$field = $value;
                }
            }

            $this->uri = $this->getPageUri();
            $this->author = new Model_User($page_row['author']);
            $this->isPageOnMain = $this->isPageOnMain();

            $this->parent = new Model_Page($this->id_parent);

            $this->getOwner();
            $this->getPageOptions();

            $this->url = '/p/' . $this->id . ($this->uri ? '/' . $this->uri : '');
            $this->commentsCount = $this->getCommentsCount();

            $this->isPostedInVK = Model_Services_Vk::getPostIdByArticleId($this->id);

            $this->stats = new Model_Stats(Model_Stats::PAGE_VIEWS, $this->id);
            $this->views = $this->stats->get();
        }

        return $this;
    }

    public function insert()
    {
        $page = Dao_Pages::insert()
                         ->set('author', $this->author->id)
                         ->set('id_parent', $this->id_parent)
                         ->set('title', $this->title)
                         ->set('content', $this->content)
                         ->set('cover', $this->cover)
                         ->set('rich_view', $this->rich_view)
                         ->set('dt_pin', $this->dt_pin)
                         ->set('type', $this->type);

        $pageId = $page->execute();

        if ($pageId) {
            return new Model_Page($pageId);
        }
    }

    public function update()
    {
        $page = Dao_Pages::update()
                         ->where('id', '=', $this->id)
                         ->set('status', $this->status)
                         ->set('id_parent', $this->id_parent)
                         ->set('title', $this->title)
                         ->set('cover', $this->cover)
                         ->set('content', $this->content)
                         ->set('rich_view', $this->rich_view)
                         ->set('dt_pin', $this->dt_pin)
                         ->set('type', $this->type);

        $page->clearcache('page:' . $this->id, ['site_menu']);

        $page->execute();

        Cache::instance('memcacheimp')->delete_tag($this->modelCacheKey);

        return $this;
    }

    public function setAsRemoved()
    {
        $this->status = self::STATUS_REMOVED_PAGE;
        $this->update();

        /** remove from feeds */
        $this->removePageFromFeeds();

        /* remove comments */
        $comments = Model_Comment::getCommentsByPageId($this->id);

        foreach ($comments as $comment) {
            $comment->delete();
        }

        /* remove childs */
        $this->getChildrenPages();

        foreach ($this->children as $page) {
            $page->setAsRemoved();
        }

        return true;
    }

    /**
     * @param $page_rows
     *
     * @return array
     */
    public static function rowsToModels($page_rows)
    {
        $pages = [];

        if (!empty($page_rows)) {
            foreach ($page_rows as $page_row) {
                try {
                    $page = new Model_Page();

                    $page->fillByRow($page_row);

                    $page->modelCacheKey = Arr::get($_SERVER, 'DOMAIN', 'codex.media') . ':model:page:' . $page->id;
                    $page->content = $page->validateContent();
                    $page->blocks = $page->getBlocks();
                    $page->description = $page->getDescription();

                    array_push($pages, $page);
                } catch (Exception $e) {
                    \Hawk\Catcher::get()->sendException($e);
                }
            }
        }

        return $pages;
    }

    public function getChildrenPages()
    {
        $query = Dao_Pages::select()
                          ->where('status', '=', self::STATUS_SHOWING_PAGE)
                          ->where('id_parent', '=', $this->id)
                          ->order_by('id', 'ASC')
                          ->execute();

        return self::rowsToModels($query);
    }

    private function getPageUri()
    {
        $title = $this->title;

        $title = Model_Methods::getUriByTitle($title);

        return strtolower($title);
    }

    /**
     * Return array of blocks classes from JSON object stored in $this->content
     *
     * @throws Kohana_Exception error thrown by CodeXEditor vendor module
     *
     * @return Array - list of page blocks
     */
    public function getBlocks()
    {
        $cacheKey = $this->modelCacheKey . ':blocks';

        $blocks = Cache::instance('memcacheimp')->get($cacheKey);

        if ($blocks) {
            return $blocks;
        }

        try {
            $editor = new EditorJS($this->content, self::getEditorConfig());
            $blocks = $editor->getBlocks();
        } catch (Exception $e) {
            throw new Kohana_Exception("EditorJS (article:" . $this->id . "): " . $e->getMessage());
        }

        Cache::instance('memcacheimp')->set($cacheKey, $blocks, [$this->modelCacheKey]);

        return $blocks;
    }

    /**
     * Gets config for CodeX Editor, containing rules for validation Editor Tools data
     *
     * @throws Exceptions_ConfigMissedException - Failed to get Editorjs config data
     *
     * @return string - Editor's config data
     */
    public static function getEditorConfig()
    {
        try {
            return file_get_contents(APPPATH . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'editorjs-config.json');
        } catch (Exception $e) {
            throw new Exceptions_ConfigMissedException("EditorJS config not found");
        }
    }

    /**
     * Pass JSON with page data through CodexEditor class for validate blocks data
     *
     * @param bool $escapeHTML - if TRUE, escapes HTML entities
     *
     * @throws Kohana_Exception if data is not valid
     *
     * @return string - JSON with validated data
     */
    public function validateContent($escapeHTML = false)
    {
        $cacheKey = $this->modelCacheKey . ':content';

        $content = Cache::instance('memcacheimp')->get($cacheKey);

        if ($content) {
            return $content;
        }

        try {
            $editor = new EditorJS($this->content, self::getEditorConfig());

            $content = json_encode(["blocks" => $editor->getBlocks()]);
        } catch (Exception $e) {
            throw new Kohana_Exception("EditorJS (article:" . $this->id
                                       . "):" . $e->getMessage());
        }

        Cache::instance('memcacheimp')->set($cacheKey, $content, [$this->modelCacheKey]);

        return $content;
    }

    /**
     * Adds page to feed
     *
     * @param string $type - feed type
     */
    public function addToFeed($type = Model_Feed_Pages::ALL)
    {
        $feed = new Model_Feed_Pages($type);
        $feed->add($this->id);
    }

    /**
     * Removes page from feed
     *
     * @param string $type - feed type
     */
    public function removeFromFeed($type = Model_Feed_Pages::ALL)
    {
        $feed = new Model_Feed_Pages($type);
        $feed->remove($this->id);
    }

    public function toggleFeed($type = Model_Feed_Pages::ALL)
    {
        $feed = new Model_Feed_Pages($type);

        if (!$feed->isExist($this->id)) {
            $this->addToFeed($type);
        } else {
            $this->removeFromFeed($type);
        }
    }

    /**
     * Checks if page in site menu
     *
     * @return bool
     */
    public function isMenuItem()
    {
        $feed = new Model_Feed_Pages(Model_Feed_Pages::MENU);

        return $feed->isExist($this->id);
    }

    /**
     * Checks if page in news feed
     *
     * @return bool
     */
    public function isPageOnMain()
    {
        $feed = new Model_Feed_Pages(Model_Feed_Pages::MAIN);

        return $feed->isExist($this->id);
    }

    /**
     * Remove page from all feeds
     *
     * TODO: реализовать изящнее. Может, сделать статичный метод в Model_Feed_Pages
     */
    public function removePageFromFeeds()
    {
        $this->removeFromFeed(Model_Feed_Pages::MAIN);
        $this->removeFromFeed(Model_Feed_Pages::ALL);
        $this->removeFromFeed(Model_Feed_Pages::TEACHERS);
        $this->removeFromFeed(Model_Feed_Pages::MENU);
        $this->removeFromFeed(Model_Feed_Pages::EVENTS);
    }

    /**
     * Функция находит первый блок paragraph и возвращает его в качестве превью
     *
     * #TODO возвращать и научиться обрабатывать блок(-и) любого типа с параметром cover = true
     */
    public function getDescription()
    {
        $blocks = $this->blocks;

        if ($blocks) {
            foreach ($blocks as $block) {
                if ($block['type'] == 'paragraph') {
                    return $block['data']['text'];
                }
            }
        }

        return '';
    }

    /**
     * Returns comments count for current page
     * Uses cache with TAG 'comment:by:page:<PAGE_ID>' that clears in comments insertion/deletion
     *
     * @return int comments count
     */
    public function getCommentsCount()
    {
        $cacheKey = 'comments:count:by:page:' . $this->id;

        $comments = Dao_Comments::select('id')
                                ->where('page_id', '=', $this->id)
                                ->where('is_removed', '=', 0)
                                ->cached(Date::MINUTE * 5, $cacheKey, ['comments:by:page:' . $this->id])
                                ->execute();

        return $comments ? count($comments) : 0;
    }

    public function getComments()
    {
        return Model_Comment::getCommentsByPageId($this->id);
    }

    public function getUrlToParentPage()
    {
        if ($this->id_parent != 0) {
            return '/p/' . $this->parent->id . '/' . $this->parent->uri;
        } elseif (!$this->isMenuItem()) {
            return '/user/' . $this->author->id;
        } else {
            return '/';
        }
    }

    /**
     * Checks if $user can modify page
     *
     * @param Model_User $user
     *
     * @return bool
     */
    public function canModify($user)
    {
        if ($user->isAdmin()) {
            return true;
        }

        if (!$user->id) {
            return false;
        }

        if (!$user->isConfirmed || $user->isBanned) {
            return false;
        }

        if ($this->parent->id && $this->parent->author->id != $user->id) {
            return false;
        }

        if ($this->id && $this->author->id != $user->id) {
            return false;
        }

        return true;
    }

    /**
     * Determines who is author of event, person or community
     * Doesn't write anything to database
     */
    public function getOwner()
    {
        if ($this->type == self::EVENT && $this->parent->type == self::COMMUNITY) {
            $this->owner["name"] = $this->parent->title;
            $this->owner["photo"] = !empty($this->parent->cover) ? '/upload/pages/covers/b_' . $this->parent->cover : null;
            $this->owner["url"] = $this->parent->url;
        } else {
            $this->owner["name"] = $this->author->shortName;
            $this->owner["photo"] = $this->author->photo;
            $this->owner["url"] = '/user/' . $this->author->id;
        }
    }

    /**
     * Functions for inserting, updating and deleting page options database values
     * Page options are additional things some page types may have
     *
     * For example, 'short_description' for community page type,
     * 'event_date' and 'is_paid' for events
     *
     * @param mixed $key
     * @param mixed $value
     */

    /**
     * Insert page option value into database
     *
     * @param $key
     * @param $value
     */
    public function insertPageOption($key, $value)
    {
        Dao_PageOptions::insert()
            ->set('page_id', $this->id)
            ->set('key', $key)
            ->set('value', $value)
            ->clearcache('page:' . $this->id)
            ->execute();
    }

    /**
     * Update page option database value
     *
     * @param string $key
     * @param string $value
     */
    public function updatePageOption($key, $value)
    {
        Dao_PageOptions::update()
            ->where('page_id', '=', $this->id)
            ->where('key', '=', $key)
            ->set('value', $value)
            ->clearcache('page:' . $this->id)
            ->execute();
    }

    /**
     * Remove from database page option with specific key
     *
     * @param string $key
     */
    public function removePageOption($key)
    {
        Dao_PageOptions::delete()
            ->where('page_id', '=', $this->id)
            ->where('key', '=', $key)
            ->clearcache('page:' . $this->id)
            ->execute();
    }

    /**
     * Check if page option record with specific key exists
     *
     * @param string $key
     *
     * @return bool
     */
    public function pageOptionExists($key)
    {
        $result = Dao_PageOptions::select()
            ->where('page_id', '=', $this->id)
            ->where('key', '=', $key)
            ->execute();

        return (bool) $result;
    }

    /**
     * Remove all page options records
     */
    public function removePageOptions()
    {
        Dao_PageOptions::delete()
            ->where('page_id', '=', $this->id)
            ->clearcache('page:' . $this->id)
            ->execute();
    }

    /**
     * Get all page options of specific page
     */
    public function getPageOptions()
    {
        $page_options = Dao_PageOptions::select()
            ->where('page_id', '=', $this->id)
            ->cached(Date::MINUTE * 5, 'page:' . $this->id)
            ->execute();

        $this->setPageOptions($page_options);
    }

    /**
     * Create object with page options from database row
     *
     * @param resource $page_options Page options data from the database
     *
     * @return Model_Page
     */
    public function setPageOptions($page_options)
    {
        /**
         * Initialize empty array to store page options
         */
        $data = [];

        if (empty($page_options)) {
            return $this;
        }

        /**
         * Fill page optins object with database values
         */
        foreach ($page_options as $page_option) {
            $data[$page_option['key']] = $page_option['value'];
        }

        $this->options = $data;

        return $this;
    }

    /**
     * This transforms page content to store in Elastic db
     * Take paragraphs, headers and lists and glue them in search string, 'text'
     *
     * @throws Exception - error thrown by EditorJS vendor module
     *
     * @return array ['title', 'text'] - page in Elastic db format
     */
    public function toElasticFormat()
    {
        $text = [];
        /** Use $this->getBlocks() to rebuild 'blocks' from fresh 'content' */
        foreach ($this->getBlocks() as $content_block) {
            switch ($content_block['type']) {
                case 'list':
                    array_push(
                        $text,
                        implode("\n", $content_block['data']['items'])
                    );
                    break;
                case 'paragraph':
                case 'header':
                    array_push($text, $content_block['data']['text']);
                    break;
                default:
                    break;
            }
        }

        return [
            'title' => $this->title,
            'text' => empty($text) ? "" : implode("\n", $text)
        ];
    }
}
