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
 * Doctrine_Ticket_DC23bTestCase
 *
 * @package     Doctrine
 * @author      Konsta Vesterinen <kvesteri@cc.hut.fi>
 * @license     http://www.opensource.org/licenses/lgpl-license.php LGPL
 * @category    Object Relational Mapping
 * @link        www.doctrine-project.org
 * @since       1.0
 * @version     $Revision$
 */
#[\PHPUnit\Framework\Attributes\Group('tickets')]
#[\PHPUnit\Framework\Attributes\Group('database')]
class Doctrine_Ticket_DC23bTestCase extends Doctrine_UnitTestCase
{
    public function prepareTables(): void
    {
        $this->tables[] = 'Ticket_Product';
        $this->tables[] = 'Ticket_Site';
        $this->tables[] = 'Ticket_Multiple';
        $this->tables[] = 'Ticket_MultipleValue';
        parent::prepareTables();
    }

    public function testInlineSite(): void
    {
        $yml = <<<END
            ---
            Ticket_Product:
              Product_1:
                name: book
                Site:
                  name: test
            END;
        Doctrine_Core::loadData($this->writeYamlFixture($yml), true);

        $this->conn->clear();

        $query = new Doctrine_Query();
        $query->from('Ticket_Product p, p.Site s')
            ->where('p.name = ?', 'book');

        $product = $query->execute()->getFirst();
        self::assertInstanceOf(Ticket_Product::class, $product);

        $this->assertEquals('book', $product->name);
        $this->assertEquals(true, is_object($product->Site));
        $this->assertEquals('test', $product->Site->name);
    }

    public function testMultiple(): void
    {
        $yml = <<<END
            ---
            Ticket_Multiple:
              ISBN:
                name: isbn

            Ticket_Product:
              Product_1:
                name: book2

            Ticket_MultipleValue:
              Val_1:
                value: 123345678
                Multiple: ISBN
                Product: Product_1
            END;
        try {
            Doctrine_Core::loadData($this->writeYamlFixture($yml), true);

            $this->conn->clear();

            $query = new Doctrine_Query();
            $query->from('Ticket_Product p, p.MultipleValues v, v.Multiple m')
                ->where('p.name = ?', 'book2');

            $product = $query->fetchOne();
            self::assertInstanceOf(Ticket_Product::class, $product);

            $this->assertEquals('book2', $product->name);
            $this->assertEquals(1, $product->MultipleValues->count());
            $this->assertEquals('123345678', $product->MultipleValues[0]->value);
            $this->assertEquals(true, is_object($product->MultipleValues[0]->Multiple));
            $this->assertEquals('isbn', $product->MultipleValues[0]->Multiple->name);

        } catch (Exception $e) {
            $this->fail($e->getMessage());
        }
    }

    public function testInlineMultiple(): void
    {
        $yml = <<<END
            ---
            Ticket_Multiple:
              ISBN2:
                name: isbn2

            Ticket_Product:
              Product_1:
                name: book3
                MultipleValues:
                  Multi_1:
                    value: 123345678
                    Multiple: ISBN2
            END;
        Doctrine_Core::loadData($this->writeYamlFixture($yml), true);

        $this->conn->clear();

        $query = new Doctrine_Query();
        $query->from('Ticket_Product p, p.MultipleValues v, v.Multiple m')
            ->where('p.name = ?', 'book3');

        $product = $query->fetchOne();
        self::assertInstanceOf(Ticket_Product::class, $product);

        $this->assertEquals('book3', $product->name);
        $this->assertEquals(1, $product->MultipleValues->count());
        $this->assertEquals('123345678', $product->MultipleValues[0]->value);
        $this->assertEquals(true, is_object($product->MultipleValues[0]->Multiple));
        $this->assertEquals('isbn2', $product->MultipleValues[0]->Multiple->name);
    }
}

/**
 * @property Doctrine_Collection $MultipleValues
 * @property Ticket_Site $Site
 * @property string|null $name
 */
class Ticket_Product extends Doctrine_Record
{
    public function setTableDefinition()
    {
        $this->hasColumn('site_id', 'integer', null, array('type' => 'integer'));
        $this->hasColumn('name', 'string', 255, array('type' => 'string', 'notnull' => true, 'length' => '255'));
    }

    public function setUp()
    {
        $this->hasOne('Ticket_Site as Site', array('local' => 'site_id',
                                    'foreign'              => 'id'));
        $this->hasMany('Ticket_MultipleValue as MultipleValues', array('local' => 'id',
                                                              'foreign'        => 'product_id'));
    }
}
class Ticket_Site extends Doctrine_Record
{
    public function setTableDefinition()
    {
        $this->hasColumn('name', 'string', 255, array('type' => 'string', 'length' => '255'));
    }

    public function setUp()
    {
        $this->hasMany('Ticket_Product as Products', array('local' => 'id',
                                        'foreign'                  => 'site_id'));
    }
}
class Ticket_Multiple extends Doctrine_Record
{
    public function setTableDefinition()
    {
        $this->hasColumn('name', 'string', 255, array('type' => 'string', 'notnull' => true, 'length' => '255'));
    }

    public function setUp()
    {
        $this->hasMany('Ticket_MultipleValue as MultipleValues', array('local' => 'id',
                                                 'foreign'                     => 'multiple_id'));
    }
}
class Ticket_MultipleValue extends Doctrine_Record
{
    public function setTableDefinition()
    {
        $this->hasColumn('product_id', 'integer', null, array('type' => 'integer', 'primary' => true));
        $this->hasColumn('multiple_id', 'integer', null, array('type' => 'integer', 'primary' => true));
        $this->hasColumn('value', 'clob', null, array('type' => 'clob'));
    }

    public function setUp()
    {
        $this->hasOne('Ticket_Multiple as Multiple', array('local' => 'multiple_id',
                                                       'foreign'   => 'id'));

        $this->hasOne('Ticket_Product as Product', array('local' => 'product_id',
                                        'foreign'                => 'id'));
    }
}
