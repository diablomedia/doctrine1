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
 * Doctrine_Connection_CustomTestCase
 *
 * @package     Doctrine
 * @author      Konsta Vesterinen <kvesteri@cc.hut.fi>
 * @license     http://www.opensource.org/licenses/lgpl-license.php LGPL
 * @category    Object Relational Mapping
 * @link        www.doctrine-project.org
 * @since       1.0
 * @version     $Revision$
 */
#[\PHPUnit\Framework\Attributes\Group('driver')]
class Doctrine_Connection_CustomTestCase extends Doctrine_UnitTestCase
{
    /** @var Doctrine_Connection */
    protected $_conn;
    /** @var PDO|Doctrine_Adapter_Interface */
    protected $_dbh;

    public function setUp(): void
    {
        $manager = Doctrine_Manager::getInstance();
        $manager->registerConnectionDriver('test', 'Doctrine_Connection_Test');
        $this->_conn = $manager->openConnection('test://username:password@localhost/dbname', false);
        $this->_dbh  = $this->_conn->getDbh();
    }

    public function testConnection(): void
    {
        $this->assertInstanceOf(Doctrine_Connection_Test::class, $this->_conn);
        $this->assertInstanceOf(Doctrine_Adapter_Test::class, $this->_dbh);
    }
}

class Doctrine_Connection_Test extends Doctrine_Connection_Common
{
}

class Doctrine_Adapter_Test implements Doctrine_Adapter_Interface
{
    public function prepare($prepareString)
    {
        throw new BadMethodCallException(__METHOD__);
    }

    public function query($queryString)
    {
        throw new BadMethodCallException(__METHOD__);
    }

    public function quote($input)
    {
        throw new BadMethodCallException(__METHOD__);
    }

    public function exec($statement)
    {
        throw new BadMethodCallException(__METHOD__);
    }

    public function lastInsertId()
    {
        throw new BadMethodCallException(__METHOD__);
    }

    public function beginTransaction()
    {
        throw new BadMethodCallException(__METHOD__);
    }

    public function commit()
    {
        throw new BadMethodCallException(__METHOD__);
    }

    public function rollBack()
    {
        throw new BadMethodCallException(__METHOD__);
    }

    public function errorCode()
    {
        throw new BadMethodCallException(__METHOD__);
    }

    public function errorInfo()
    {
        throw new BadMethodCallException(__METHOD__);
    }

    public function getAttribute($attribute)
    {
        throw new BadMethodCallException(__METHOD__);
    }

    public function setAttribute($attribute, $value)
    {
        return true;
    }

    public function sqliteCreateFunction(): void
    {
    }
}
