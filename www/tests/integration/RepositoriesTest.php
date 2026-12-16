<?php
/**
 * Integration tests for the Repository layer (Domain <-> MySQL) against a
 * real test database.
 *
 * The suite is skipped unless TEST_DB_HOST is set (see tests/bootstrap.php).
 * The test database schema is loaded from migrations/!_codex-media.sql.
 */
class RepositoriesTest extends PHPUnit\Framework\TestCase
{
    protected static function requireTestDb(): void
    {
        if (!getenv('TEST_DB_HOST')) {
            static::markTestSkipped('Set TEST_DB_HOST to run integration tests');
        }
    }

    protected function setUp(): void
    {
        self::requireTestDb();

        DB::delete('pages')->where('id', '>', 0)->execute();
        DB::delete('comments')->where('id', '>', 0)->execute();
        DB::delete('users')->where('id', '>', 0)->execute();
        DB::delete('files')->where('id', '>', 0)->execute();
        DB::delete('settings')->where('name', '>', '')->execute();
    }

    // ---------------------------------------------------------------- pages

    public function testPageRepositorySaveInsertAndFindById(): void
    {
        $repo = new Repository_PageRepository();

        $page = new Domain_Page([
            'title' => 'Repo page',
            'content' => 'Hello',
            'type' => Domain_Page::TYPE_PAGE,
            'author_id' => 1,
        ]);

        $id = $repo->save($page);
        $this->assertGreaterThan(0, $id);
        $this->assertSame($id, $page->id);

        $found = $repo->findById($id);
        $this->assertNotNull($found);
        $this->assertSame('Repo page', $found->title);
        $this->assertSame('Hello', $found->content);
        $this->assertSame(Domain_Page::TYPE_PAGE, $found->type);
        $this->assertSame(Domain_Page::STATUS_SHOWING, $found->status);
        $this->assertSame(1, $found->author_id);
    }

    public function testPageRepositorySaveUpdate(): void
    {
        $repo = new Repository_PageRepository();

        $page = new Domain_Page(['title' => 'Before', 'content' => 'x', 'type' => Domain_Page::TYPE_PAGE, 'author_id' => 1]);
        $id = $repo->save($page);

        $page->title = 'After';
        $page->status = Domain_Page::STATUS_HIDDEN;
        $repo->save($page);

        $found = $repo->findById($id);
        $this->assertSame('After', $found->title);
        $this->assertSame(Domain_Page::STATUS_HIDDEN, $found->status);
    }

    public function testPageRepositoryFindByIdReturnsNullForMissing(): void
    {
        $repo = new Repository_PageRepository();
        $this->assertNull($repo->findById(999999));
    }

    public function testPageRepositoryFindMany(): void
    {
        $repo = new Repository_PageRepository();

        $a = new Domain_Page(['title' => 'A', 'type' => Domain_Page::TYPE_PAGE, 'author_id' => 1]);
        $b = new Domain_Page(['title' => 'B', 'type' => Domain_Page::TYPE_PAGE, 'author_id' => 1]);
        $repo->save($a);
        $repo->save($b);

        $pages = $repo->findMany([$a->id, $b->id]);
        $this->assertCount(2, $pages);
        $this->assertSame([], $repo->findMany([]));
    }

    public function testPageRepositoryFindByAuthorIdOnlyShowing(): void
    {
        $repo = new Repository_PageRepository();

        $shown = new Domain_Page(['title' => 'Shown', 'type' => Domain_Page::TYPE_PAGE, 'author_id' => 5]);
        $repo->save($shown);

        // Insert with explicit hidden status, then flip it via the update path
        $hidden = new Domain_Page(['title' => 'Hidden', 'type' => Domain_Page::TYPE_PAGE, 'author_id' => 5]);
        $hiddenId = $repo->save($hidden);
        DB::update('pages')->set(['status' => Domain_Page::STATUS_HIDDEN])->where('id', '=', $hiddenId)->execute();

        $pages = $repo->findByAuthorId(5);
        $this->assertCount(1, $pages);
        $this->assertSame('Shown', $pages[0]->title);
    }

    public function testPageRepositoryFindByParentId(): void
    {
        $repo = new Repository_PageRepository();

        $parent = new Domain_Page(['title' => 'Parent', 'type' => Domain_Page::TYPE_PAGE, 'author_id' => 1]);
        $repo->save($parent);

        $child = new Domain_Page(['title' => 'Child', 'type' => Domain_Page::TYPE_PAGE, 'author_id' => 1, 'parent_id' => $parent->id]);
        $repo->save($child);

        $children = $repo->findByParentId($parent->id);
        $this->assertCount(1, $children);
        $this->assertSame('Child', $children[0]->title);
    }

    public function testPageRepositoryFindByType(): void
    {
        $repo = new Repository_PageRepository();

        $news = new Domain_Page(['title' => 'News', 'type' => Domain_Page::TYPE_NEWS, 'author_id' => 1]);
        $blog = new Domain_Page(['title' => 'Blog', 'type' => Domain_Page::TYPE_BLOG, 'author_id' => 1]);
        $repo->save($news);
        $repo->save($blog);

        $this->assertCount(1, $repo->findByType(Domain_Page::TYPE_NEWS));
        $this->assertCount(1, $repo->findByType(Domain_Page::TYPE_BLOG));
    }

    public function testPageRepositoryDelete(): void
    {
        $repo = new Repository_PageRepository();

        $page = new Domain_Page(['title' => 'Doomed', 'type' => Domain_Page::TYPE_PAGE, 'author_id' => 1]);
        $id = $repo->save($page);

        $repo->delete($id);
        $this->assertNull($repo->findById($id));
    }

    // ---------------------------------------------------------------- users

    public function testUserRepositorySaveInsertAndFindById(): void
    {
        $repo = new Repository_UserRepository();

        $user = new Domain_User([
            'email' => 'repo@example.com',
            'name' => 'Repo User',
            'password' => 'secret-hash',
            'role' => Domain_User::ROLE_TEACHER,
            'is_confirmed' => true,
        ]);

        $id = $repo->save($user);
        $this->assertGreaterThan(0, $id);

        $found = $repo->findById($id);
        $this->assertNotNull($found);
        $this->assertSame('repo@example.com', $found->email);
        $this->assertSame('Repo User', $found->name);
        $this->assertSame('secret-hash', $found->password);
        $this->assertSame(Domain_User::ROLE_TEACHER, $found->role);
        $this->assertTrue($found->is_confirmed);
    }

    public function testUserRepositoryFindByEmail(): void
    {
        $repo = new Repository_UserRepository();

        $user = new Domain_User(['email' => 'findme@example.com', 'name' => 'Find']);
        $repo->save($user);

        $found = $repo->findByEmail('findme@example.com');
        $this->assertNotNull($found);
        $this->assertSame($user->id, $found->id);

        $this->assertNull($repo->findByEmail('nobody@example.com'));
    }

    public function testUserRepositorySaveUpdateKeepsPassword(): void
    {
        $repo = new Repository_UserRepository();

        $user = new Domain_User(['email' => 'upd@example.com', 'name' => 'Old', 'password' => 'hash1']);
        $id = $repo->save($user);

        $user->name = 'New';
        $user->status = Domain_User::STATUS_BANNED;
        $repo->save($user);

        $found = $repo->findById($id);
        $this->assertSame('New', $found->name);
        $this->assertSame(Domain_User::STATUS_BANNED, $found->status);
        // update path must not touch the password column
        $this->assertSame('hash1', $found->password);
    }

    public function testUserRepositoryDelete(): void
    {
        $repo = new Repository_UserRepository();

        $user = new Domain_User(['email' => 'del@example.com', 'name' => 'Del']);
        $id = $repo->save($user);

        $repo->delete($id);
        $this->assertNull($repo->findById($id));
    }

    // ------------------------------------------------------------- comments

    public function testCommentRepositorySaveRootCommentPointsToItself(): void
    {
        $repo = new Repository_CommentRepository();

        $comment = new Domain_Comment([
            'page_id' => 100,
            'user_id' => 1,
            'text' => 'Root comment',
        ]);

        $id = $repo->save($comment);
        $this->assertGreaterThan(0, $id);

        $found = $repo->findById($id);
        $this->assertSame($id, $found->root_id);
        $this->assertSame(0, $found->parent_id);
        $this->assertTrue($found->isRoot());
    }

    public function testCommentRepositoryFindByPageIdSkipsRemoved(): void
    {
        $repo = new Repository_CommentRepository();

        $a = new Domain_Comment(['page_id' => 200, 'user_id' => 1, 'text' => 'A']);
        $b = new Domain_Comment(['page_id' => 200, 'user_id' => 1, 'text' => 'B']);
        $repo->save($a);
        $repo->save($b);

        $repo->markRemoved($b->id, 200);

        $comments = $repo->findByPageId(200);
        $this->assertCount(1, $comments);
        $this->assertSame('A', $comments[0]->text);
    }

    public function testCommentRepositoryFindSubcomments(): void
    {
        $repo = new Repository_CommentRepository();

        $root = new Domain_Comment(['page_id' => 300, 'user_id' => 1, 'text' => 'Root']);
        $repo->save($root);

        $reply = new Domain_Comment(['page_id' => 300, 'user_id' => 2, 'text' => 'Reply', 'root_id' => $root->id, 'parent_id' => $root->id]);
        $repo->save($reply);

        $subcomments = $repo->findSubcomments($root->id);
        $this->assertCount(1, $subcomments);
        $this->assertSame('Reply', $subcomments[0]->text);
        $this->assertTrue($subcomments[0]->hasParent());
    }

    public function testCommentRepositoryFindByUserId(): void
    {
        $repo = new Repository_CommentRepository();

        $c1 = new Domain_Comment(['page_id' => 400, 'user_id' => 42, 'text' => 'One']);
        $c2 = new Domain_Comment(['page_id' => 401, 'user_id' => 42, 'text' => 'Two']);
        $repo->save($c1);
        $repo->save($c2);

        $comments = $repo->findByUserId(42);
        $this->assertCount(2, $comments);
        // ordered by id DESC
        $this->assertSame('Two', $comments[0]->text);
    }

    // ------------------------------------------------------------ settings

    public function testSettingsRepositorySaveInsertAndUpdate(): void
    {
        $repo = new Repository_SettingsRepository();

        $repo->save(new Domain_Settings(['name' => 'test_key', 'value' => 'v1', 'label' => 'Test']));

        $found = $repo->findByName('test_key');
        $this->assertNotNull($found);
        $this->assertSame('v1', $found->value);
        $this->assertSame('Test', $found->label);

        $repo->save(new Domain_Settings(['name' => 'test_key', 'value' => 'v2']));

        $found = $repo->findByName('test_key');
        $this->assertSame('v2', $found->value);
    }

    public function testSettingsRepositoryFindByNameReturnsNullForMissing(): void
    {
        $repo = new Repository_SettingsRepository();
        $this->assertNull($repo->findByName('no_such_setting_xyz'));
    }

    public function testSettingsRepositoryDelete(): void
    {
        $repo = new Repository_SettingsRepository();

        $repo->save(new Domain_Settings(['name' => 'to_delete', 'value' => 'x']));
        $repo->delete('to_delete');

        $this->assertNull($repo->findByName('to_delete'));
    }

    // --------------------------------------------------------------- files

    public function testFileRepositorySaveInsertAndFindByHashHex(): void
    {
        $repo = new Repository_FileRepository();

        $hashHex = bin2hex(random_bytes(16));
        $file = new Domain_File([
            'filename' => 'photo.jpg',
            'title' => 'Photo',
            'author' => 1,
            'size' => 2048.0,
            'extension' => 'jpg',
            'mime' => 'image/jpeg',
            'type' => Domain_File::EDITOR_IMAGE,
            // save() expects a hex string and converts it to binary itself
            'file_hash' => $hashHex,
        ]);

        $id = $repo->save($file);
        $this->assertGreaterThan(0, $id);

        $found = $repo->findByHashHex($hashHex);
        $this->assertNotNull($found);
        $this->assertSame('photo.jpg', $found->filename);
        $this->assertSame(2048.0, $found->size);
        $this->assertSame($hashHex, $found->getHashHex());
        $this->assertSame(Domain_File::EDITOR_IMAGE, $found->type);
    }

    public function testFileRepositorySaveUpdateTitleAndRemoved(): void
    {
        $repo = new Repository_FileRepository();

        $file = new Domain_File([
            'filename' => 'doc.pdf',
            'title' => 'Old title',
            'author' => 1,
            'size' => 10.0,
            'extension' => 'pdf',
            'type' => Domain_File::EDITOR_FILE,
        ]);
        $id = $repo->save($file);

        $file->title = 'New title';
        $file->is_removed = true;
        $repo->save($file);

        $found = $repo->findById($id);
        $this->assertSame('New title', $found->title);
        $this->assertTrue($found->is_removed);
    }

    public function testFileRepositoryFindByHashHexReturnsNullForMissing(): void
    {
        $repo = new Repository_FileRepository();
        $this->assertNull($repo->findByHashHex(bin2hex(random_bytes(16))));
    }
}