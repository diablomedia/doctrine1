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
 * Doctrine_Record_FilterTestCase
 *
 * @package     Doctrine
 * @author      Konsta Vesterinen <kvesteri@cc.hut.fi>
 * @license     http://www.opensource.org/licenses/lgpl-license.php LGPL
 * @category    Object Relational Mapping
 * @link        www.doctrine-project.org
 * @since       1.0
 * @version     $Revision$
 */
#[\PHPUnit\Framework\Attributes\Group('record')]
#[\PHPUnit\Framework\Attributes\Group('database')]
class Doctrine_Record_FilterTestCase extends Doctrine_UnitTestCase
{
    public function prepareData(): void
    {
    }
    public function prepareTables(): void
    {
        $this->tables = array('CompositeRecord', 'RelatedCompositeRecord');

        parent::prepareTables();
    }
    public function testStandardFiltersThrowsExceptionWhenGettingUnknownProperties(): void
    {
        $u = new User();

        $this->expectException(Doctrine_Record_Exception::class);
        $u->unknown;
    }

    public function testStandardFiltersThrowsExceptionWhenSettingUnknownProperties(): void
    {
        $u = new User();

        $this->expectException(Doctrine_Record_Exception::class);
        $u->unknown = 'something';
    }

    public function testCompoundFilterSupportsAccessingRelatedComponentProperties(): void
    {
        $u = new CompositeRecord();

        $u->name    = 'someone';
        $u->address = 'something';

        $u->save();

        $this->assertEquals('someone', $u->name);
        $this->assertEquals('something', $u->address);
        $this->assertEquals('something', $u->Related->address);
        $this->conn->clear();
        $loaded = $this->conn->queryOne('FROM CompositeRecord c INNER JOIN c.Related r WHERE c.id = ?', array($u->id));
        self::assertInstanceOf(CompositeRecord::class, $loaded);
        $this->assertSame('something', $loaded->address);
        $this->assertSame($loaded->id, $loaded->Related->foreign_id);
    }
}
/**
 * @property int|string|null $id
 * @property RelatedCompositeRecord $Related
 * @property string $address
 * @property string|null $name
 */
class CompositeRecord extends Doctrine_Record
{
    public function setTableDefinition()
    {
        $this->hasColumn('name', 'string');
    }
    public function setUp()
    {
        $this->hasOne('RelatedCompositeRecord as Related', array('foreign' => 'foreign_id'));

        $this->unshiftFilter(new Doctrine_Record_Filter_Compound(array('Related')));
    }
}
/**
 * @property string|null $address
 * @property int|string|null $foreign_id
 */
class RelatedCompositeRecord extends Doctrine_Record
{
    public function setTableDefinition()
    {
        $this->hasColumn('address', 'string');
        $this->hasColumn('foreign_id', 'integer');
    }
}
