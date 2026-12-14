<?php
/*
 *  $Id$
 *
 * THIS SOFTWARE IS PROVIDED BY THE COPYRIGHT HOLDERS AND CONTRIBUTORS
 * "AS IS" AND ANY EXPRESS OR IMPLIED WARRANTIES, INCLUDING, BUT NOT
 * LIMITED TO, THE IMPLIED WARRANTIES OF MERCHANTABILITY AND FITNESS FOR
 * A PARTICULAR PURPOSE ARE DISCLAIMED. IN NO EVENT SHALL THE COPYRIGHT
 * OWNER OR CONTRIBUTORS BE LIABLE FOR ANY DIRECT, INDIRECT, INCIDENTAL,
 * SPECIAL, EXEMPLARY, OR CONSEQUENTIAL DAMAGES (INCLUDING, BUT NOT
 * LIMITED TO, PROCUREMENT OF SUBSTITUTE GOODS OR SERVICES; LOSS OF USE,
 * DATA, OR PROFITS; OR BUSINESS INTERRUPTION) HOWEVER CAUSED AND ON ANY
 * THEORY OF LIABILITY, WHETHER IN CONTRACT, STRICT LIABILITY, OR TORT
 * (INCLUDING NEGLIGENCE OR OTHERWISE) ARISING IN ANY WAY OUT OF THE USE
 * OF THIS SOFTWARE, EVEN IF ADVISED OF THE POSSIBILITY OF SUCH DAMAGE.
 *
 * This software consists of voluntary contributions made by many individuals
 * and is licensed under the LGPL. For more information, see
 * <http://www.doctrine-project.org>.
 */

/**
 * Doctrine_Query_ExpressionTestCase
 *
 * @package     Doctrine
 * @license     http://www.opensource.org/licenses/lgpl-license.php LGPL
 * @author      Konsta Vesterinen <kvesteri@cc.hut.fi>
 * @version     $Revision$
 * @category    Object Relational Mapping
 * @link        www.doctrine-project.org
 * @since       1.0
 */
#[\PHPUnit\Framework\Attributes\Group('query')]
class Doctrine_Query_ExpressionTestCase extends Doctrine_UnitTestCase
{
    public function prepareTables(): void
    {
        $this->tables = array('Email', 'Entity');
        parent::prepareTables();
    }

    public function prepareData(): void
    {
        $this->objTable->create(array('name' => 'Ada', 'loginname' => 'alice'))->save();
    }

    #[\PHPUnit\Framework\Attributes\Group('database')]
    public function testUnknownExpressionInSelectClauseThrowsException(): void
    {
        $this->conn->setAttribute(Doctrine_Core::ATTR_PORTABILITY, Doctrine_Core::PORTABILITY_ALL);
        $this->expectException(Doctrine_Query_Exception::class);
        $this->expectExceptionMessage('Unknown function SOMEUNKNOWNFUNC');
        $this->query->select("SOMEUNKNOWNFUNC(u.name, ' ', u.loginname)")->from('User u')->getSqlQuery();
    }

    #[\PHPUnit\Framework\Attributes\Group('database')]
    public function testNativeFunctionsExecuteWhenExpressionPortabilityIsDisabled(): void
    {
        $this->conn->setAttribute(
            Doctrine_Core::ATTR_PORTABILITY,
            Doctrine_Core::PORTABILITY_ALL & ~Doctrine_Core::PORTABILITY_EXPR
        );
        $query = $this->query->select("COALESCE(NULLIF(u.name, 'Ada'), u.loginname) display_name")
            ->from('User u');

        $this->assertStringContainsString('NULLIF(', $query->getSqlQuery());
        $this->assertSame('alice', $query->execute(array(), Doctrine_Core::HYDRATE_SINGLE_SCALAR));
    }

    #[\PHPUnit\Framework\Attributes\Group('database')]
    public function testNestedFunctionsFilterBoundValuesAndHydrateAliases(): void
    {
        $this->objTable->create(array('name' => 'Bob', 'loginname' => 'bob'))->save();
        $query = $this->query->select("u.id, CONCAT(UPPER(u.name), ':', LOWER(u.loginname)) label")
            ->from('User u')
            ->where('LOWER(u.name) = LOWER(?)', 'aDa');

        $this->assertSame(array(array(1, 'ADA:alice')), $query->execute(array(), Doctrine_Core::HYDRATE_NONE));
        $this->assertSame(array('ADA:alice'), Doctrine_TestDatabase::resultColumn($query->fetchArray(), 'label'));
    }

    #[\PHPUnit\Framework\Attributes\Group('database')]
    public function testUnknownColumnWithinFunctionInSelectClauseThrowsException(): void
    {
        $q = new Doctrine_Query();

        $this->expectException(Doctrine_Query_Exception::class);
        $q->parseDqlQuery('SELECT CONCAT(u.name, u.unknown) FROM User u');

        $q->execute();
    }

    #[\PHPUnit\Framework\Attributes\Group('database')]
    public function testConcatIsSupportedInSelectClause(): void
    {
        $q = new Doctrine_Query();

        $q->parseDqlQuery('SELECT u.id, CONCAT(u.name, u.loginname) FROM User u');

        $this->assertEquals('SELECT e.id AS e__id, CONCAT(e.name, e.loginname) AS e__0 FROM entity e WHERE (e.type = 0)', $q->getSqlQuery());
        $this->assertSame(array(array(1, 'Adaalice')), $q->execute(array(), Doctrine_Core::HYDRATE_NONE));
    }

    #[\PHPUnit\Framework\Attributes\Group('database')]
    public function testConcatInSelectClauseSupportsLiteralStrings(): void
    {
        $q = new Doctrine_Query();

        $q->parseDqlQuery("SELECT u.id, CONCAT(u.name, 'The Man') FROM User u");

        $this->assertEquals("SELECT e.id AS e__id, CONCAT(e.name, 'The Man') AS e__0 FROM entity e WHERE (e.type = 0)", $q->getSqlQuery());
        $this->assertSame(array(array(1, 'AdaThe Man')), $q->execute(array(), Doctrine_Core::HYDRATE_NONE));
    }

    #[\PHPUnit\Framework\Attributes\Group('database')]
    public function testConcatInSelectClauseSupportsMoreThanTwoArgs(): void
    {
        $q = new Doctrine_Query();

        $q->parseDqlQuery("SELECT u.id, CONCAT(u.name, 'The Man', u.loginname) FROM User u");

        $this->assertEquals("SELECT e.id AS e__id, CONCAT(e.name, 'The Man', e.loginname) AS e__0 FROM entity e WHERE (e.type = 0)", $q->getSqlQuery());
        $this->assertSame(array(array(1, 'AdaThe Manalice')), $q->execute(array(), Doctrine_Core::HYDRATE_NONE));
    }

    public function testNonPortableFunctionsAreSupported(): void
    {
        $query = new Doctrine_Query();
        // we are using stored procedure here, so adjust portability settings
        $this->conn->setAttribute(Doctrine_Core::ATTR_PORTABILITY, Doctrine_Core::PORTABILITY_ALL ^ Doctrine_Core::PORTABILITY_EXPR);

        $lat    = '13.23';
        $lon    = '33.23';
        $radius = '33';

        $query->select("l.*, i18n.*, GeoDistKM(l.lat, l.lon, $lat, $lon) distance")
              ->from('Location l, l.LocationI18n i18n')
              ->where('l.id <> ? AND i18n.culture = ?', array(1, 'en'))
              ->having("distance < $radius")
              ->orderby('distance ASC')
              ->groupby('l.id')
              ->limit(5);

        $this->assertEquals('SELECT l.id AS l__id, l.lat AS l__lat, l.lon AS l__lon, l2.name AS l2__name, l2.id AS l2__id, l2.culture AS l2__culture, GeoDistKM(l.lat, l.lon, 13.23, 33.23) AS l__0 FROM location l LEFT JOIN location_i18n l2 ON l.id = l2.id WHERE l.id IN (SELECT DISTINCT l3.id FROM location l3 LEFT JOIN location_i18n l4 ON l3.id = l4.id WHERE (l3.id <> ? AND l4.culture = ?) GROUP BY l3.id HAVING GeoDistKM(l3.lat, l3.lon, 13.23, 33.23) < 33 ORDER BY GeoDistKM(l3.lat, l3.lon, 13.23, 33.23) LIMIT 5) AND (l.id <> ? AND l2.culture = ?) GROUP BY l.id HAVING l__0 < 33 ORDER BY l__0 ASC', $query->getSqlQuery());

        $this->conn->setAttribute(Doctrine_Core::ATTR_PORTABILITY, Doctrine_Core::PORTABILITY_ALL);
    }
}
