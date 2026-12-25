<?php

declare(strict_types=1);

use Eris\Generators;

#[\PHPUnit\Framework\Attributes\Group('database')]
final class SluggablePropertyTest extends WritePropertyTestBase
{
    public function prepareTables(): void
    {
        $this->tables = [PropertyArticle::class, PropertyRelease::class];
        parent::prepareTables();
    }

    public function prepareData(): void {}

    private function article(string $title, ?int $site): PropertyArticle
    {
        $article = new PropertyArticle();
        $article->fromArray(['title' => $title, 'site_id' => $site]);
        $article->save();
        return $article;
    }

    public function testEquivalentTitlesCollideOnlyWithinTheSameSite(): void
    {
        $titles = ['Café News', 'CAFE / NEWS', 'cafe---news', '  café_news  '];
        $this->forAll(Generators::seq(Generators::elements([null, 0, 1])), Generators::elements($titles))
            ->withMaxSize(10)->then($this->isolated(function (array $sites, string $title) use ($titles): void {
                $counts = [];
                $expected = [];
                foreach ([null, 0, 1, ...$sites] as $site) {
                    $key = $site ?? 'global';
                    $suffix = $counts[$key] ?? 0;
                    $slug = $suffix === 0 ? 'cafe-news' : "cafe-news-$suffix";
                    $article = $this->article($suffix === 0 ? $title : $titles[$suffix % count($titles)], $site);
                    self::assertSame($slug, $article->get('slug'));
                    $counts[$key] = $suffix + 1;
                    $expected[] = ['site_id' => $site, 'slug' => $slug];
                }
                self::assertSame($expected, $this->conn->fetchAll('SELECT site_id, slug FROM property_article ORDER BY id'));
            }));
    }

    public function testCollisionsStayWithinTheColumnLimitAsSuffixesGrow(): void
    {
        $this->forAll(Generators::choose(12, 20), Generators::choose(1, 12))
            ->then($this->isolated(function (int $length, int $duplicates): void {
                $title = substr('abcdefghijklmnopqrst', 0, $length);
                $seen = [];
                for ($i = 0; $i <= $duplicates; ++$i) {
                    $article = $this->article($title, 1);
                    $slug = $article->get('slug');
                    self::assertIsString($slug);
                    self::assertMatchesRegularExpression('/^[a-z]+(-[1-9][0-9]*)?$/', $slug);
                    $prefix = explode('-', $slug)[0];
                    self::assertSame(substr($title, 0, strlen($prefix)), $prefix);
                    self::assertLessThanOrEqual(PropertyArticle::SLUG_LENGTH, strlen($slug));
                    self::assertArrayNotHasKey($slug, $seen);
                    $seen[$slug] = true;
                }
                self::assertSame(array_keys($seen), $this->conn->fetchColumn('SELECT slug FROM property_article ORDER BY id'));
            }));
    }

    public function testCustomBuildersReceiveJoinedFieldsAndKeepCaseWhenAddingSuffixes(): void
    {
        $this->forAll(Generators::elements('API', 'Php', 'SDK'), Generators::choose(0, 12), Generators::choose(1, 4))
            ->then($this->isolated(function (string $product, int $version, int $duplicates): void {
                for ($i = 0; $i <= $duplicates; ++$i) {
                    $release = new PropertyRelease();
                    $release->fromArray(['product' => $product, 'version' => $version]);
                    $release->save();
                    $base = "$product-$version";
                    self::assertSame($i === 0 ? $base : "$base-$i", $release->get('slug'));
                }
            }));
    }

    public function testManualSlugOverridesAreNormalizedAndDeduplicatedOnSave(): void
    {
        $this->forAll(Generators::choose(0, 5), Generators::elements('Café News!', 'CAFE / News', 'cafe_news'))
            ->then($this->isolated(function (int $taken, string $override): void {
                for ($i = 0; $i < $taken; ++$i) {
                    $this->article('Cafe News', 1);
                }
                $article = $this->article('Original', 1);
                $article->set('slug', $override);
                $article->save();
                $article->save();
                $article->refresh();
                self::assertSame($taken === 0 ? 'cafe-news' : "cafe-news-$taken", $article->get('slug'));
                self::assertSame('Original', $article->get('title'));
            }));
    }

    public function testGeneratedSlugsExcludeTheirOwnerAndSurviveUnrelatedUpdates(): void
    {
        $this->forAll(Generators::choose(0, 5), DoctrineGenerators::paddedInteger())
            ->then($this->isolated(function (int $taken, string $note): void {
                for ($i = 0; $i < $taken; ++$i) {
                    $this->article('Other title', 1);
                }
                $article = $this->article('Original', 1);
                $article->set('title', 'Other title!');
                $article->save();
                $expected = $taken === 0 ? 'other-title' : "other-title-$taken";
                self::assertSame($expected, $article->get('slug'));
                $article->save();
                $article->refresh();
                self::assertSame($expected, $article->get('slug'));
                $article->set('note', $note);
                $article->save();
                $article->refresh();
                self::assertSame($expected, $article->get('slug'));
                self::assertSame($note, $article->get('note'));
            }));
    }
}

final class PropertyArticle extends Doctrine_Record
{
    public const SLUG_LENGTH = 16;

    public function setTableDefinition(): void
    {
        $this->setTableName('property_article');
        $this->hasColumn('title', 'string', 64);
        $this->hasColumn('site_id', 'integer');
        $this->hasColumn('note', 'string', 64);
    }

    public function setUp(): void
    {
        $this->actAs('Sluggable', [
            'fields' => ['title'],
            'uniqueBy' => ['site_id'],
            'canUpdate' => true,
            'length' => self::SLUG_LENGTH,
        ]);
    }
}

final class PropertyRelease extends Doctrine_Record
{
    public function setTableDefinition(): void
    {
        $this->hasColumn('product', 'string', 16);
        $this->hasColumn('version', 'integer');
    }

    public function setUp(): void
    {
        $this->actAs('Sluggable', [
            'fields' => ['product', 'version'],
            'builder' => static fn(string $text): string => str_replace(' ', '-', $text),
        ]);
    }
}
