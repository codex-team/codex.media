<?php
/**
 * Integration tests for Dao_Pages / Dao_MySQL_Base against a real MySQL
 * database.
 *
 * The suite is skipped unless TEST_DB_HOST is set (see tests/bootstrap.php,
 * which overrides the `database.default` config with TEST_DB_* values).
 *
 * The test database schema is loaded from migrations/!_codex-media.sql by
 * bin/test-db.sh (or the CI workflow) before the suite runs.
 *
 * Note: queries are issued WITHOUT ->cached() so no memcache/redis is needed.
 */
class DaoPagesTest extends PHPUnit\Framework\TestCase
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

        // Clean slate for the pages table
        DB::delete('pages')->where('id', '>', 0)->execute();
    }

    private function insertPage(array $fields): int
    {
        // Dao_MySQL_Base::set() takes a single field per call
        $insert = Dao_Pages::insert();
        foreach ($fields + [
            'status' => 0,
            'id_parent' => 0,
            'title' => 'Untitled',
            'content' => '',
            'author' => 1,
        ] as $field => $value) {
            $insert->set($field, $value);
        }

        return (int) $insert->execute();
    }

    public function testInsertReturnsNewId()
    {
        $id = $this->insertPage(['title' => 'First page']);

        $this->assertGreaterThan(0, $id);
    }

    public function testSelectWithLimitOneReturnsRow()
    {
        $id = $this->insertPage(['title' => 'Single']);

        $row = Dao_Pages::select()->where('id', '=', $id)->limit(1)->execute();

        $this->assertIsArray($row);
        $this->assertSame('Single', $row['title']);
        $this->assertSame((string) $id, (string) $row['id']);
    }

    public function testSelectWithoutLimitReturnsArrayOfRows()
    {
        $this->insertPage(['title' => 'A']);
        $this->insertPage(['title' => 'B']);

        $rows = Dao_Pages::select(['id', 'title'])->execute();

        $this->assertIsArray($rows);
        $this->assertCount(2, $rows);
    }

    public function testSelectWithSelectKeyUsesColumnAsArrayKey()
    {
        $id = $this->insertPage(['title' => 'Keyed']);

        // Current behavior: the selectKey is only honored when the select
        // field list contains that column; otherwise rows come back with
        // plain numeric keys.
        $rows = Dao_Pages::select(['id', 'title'])->where('id', '=', $id)->execute('id');

        $this->assertArrayHasKey((string) $id, $rows);
        $this->assertSame('Keyed', $rows[(string) $id]['title']);
    }

    public function testWhereInFiltersRows()
    {
        $a = $this->insertPage(['title' => 'In-A']);
        $b = $this->insertPage(['title' => 'In-B']);
        $this->insertPage(['title' => 'Out']);

        $rows = Dao_Pages::select(['id', 'title'])
            ->where_in('id', [$a, $b])
            ->execute();

        $this->assertCount(2, $rows);
        $titles = array_column($rows, 'title');
        $this->assertContains('In-A', $titles);
        $this->assertContains('In-B', $titles);
    }

    public function testOrderBySortsResults()
    {
        $this->insertPage(['title' => 'zzz']);
        $this->insertPage(['title' => 'aaa']);

        $rows = Dao_Pages::select(['title'])->order_by('title', 'ASC')->execute();

        $this->assertSame('aaa', $rows[0]['title']);
        $this->assertSame('zzz', $rows[1]['title']);
    }

    public function testUpdateModifiesRow()
    {
        $id = $this->insertPage(['title' => 'Before']);

        Dao_Pages::update()
            ->set('title', 'After')
            ->where('id', '=', $id)
            ->execute();

        $row = Dao_Pages::select()->where('id', '=', $id)->limit(1)->execute();
        $this->assertSame('After', $row['title']);
    }

    public function testUpdateWithoutWhereThrows()
    {
        $this->expectException(Exception::class);

        Dao_Pages::update()->set('title', 'Nope')->execute();
    }

    public function testDeleteRemovesRow()
    {
        $id = $this->insertPage(['title' => 'Doomed']);

        Dao_Pages::delete()->where('id', '=', $id)->execute();

        $row = Dao_Pages::select()->where('id', '=', $id)->limit(1)->execute();
        $this->assertFalse($row);
    }

    public function testSelectMissingRowReturnsFalse()
    {
        $row = Dao_Pages::select()->where('id', '=', 999999)->limit(1)->execute();

        $this->assertFalse($row);
    }
}