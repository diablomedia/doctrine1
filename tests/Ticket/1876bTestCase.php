<?php

#[\PHPUnit\Framework\Attributes\Group('tickets')]
#[\PHPUnit\Framework\Attributes\Group('database')]
class Doctrine_Ticket_1876bTestCase extends Doctrine_UnitTestCase
{
    public function prepareData(): void
    {
    }

    public function prepareTables(): void
    {
        $this->tables = array(
            'T1876b_Recipe', 'T1876b_Company', 'T1876b_RecipeIngredient',
        );

        parent::prepareTables();
    }

    public function testDuplicatedParamsInSubQuery(): void
    {
        $this->connection->setAttribute(Doctrine_Core::ATTR_USE_DQL_CALLBACKS, true);

        for ($i = 0; $i < 2; $i++) {
            $company       = new T1876b_Company();
            $company->name = 'Test Company ' . ($i + 1);
            $company->save($this->connection);
        }

        for ($i = 0; $i < 10; $i++) {
            $recipe = new T1876b_Recipe();

            $recipe->name                                     = 'test ' . $i;
            $recipe->company_id                               = ($i % 3 == 0) ? 1 : 2;
            $recipe->RecipeIngredients->offsetGet(null)->name = 'test';

            $recipe->save($this->connection);

            if ($i % 2 == 0) {
                $recipe->delete($this->connection);
            }
        }

        try {
            $q = Doctrine_Query::create()
                ->from('T1876b_Recipe r')
                ->leftJoin('r.Company c')
                ->leftJoin('r.RecipeIngredients')
                ->addWhere('c.id = ?', 2);

            $this->assertEquals(
                'SELECT COUNT(*) AS num_results FROM ('
                    . 'SELECT t.id FROM t1876b__recipe t '
                    . 'LEFT JOIN t1876b__company t2 ON t.company_id = t2.id AND (t2.deleted_at IS NULL) '
                    . 'LEFT JOIN t1876b__recipe_ingredient t3 ON t.id = t3.recipe_id AND (t3.deleted_at IS NULL) '
                    . 'WHERE t2.id = ? AND (t.deleted_at IS NULL) GROUP BY t.id'
                . ') dctrn_count_query',
                $q->getCountSqlQuery()
            );
            $this->assertEquals(3, $q->count());
        } catch (Exception $e) {
            throw $e;
        }

        $this->connection->setAttribute(Doctrine_Core::ATTR_USE_DQL_CALLBACKS, false);
    }
}


/**
 * @property Doctrine_Collection $RecipeIngredients
 * @property int|string|null $company_id
 * @property string|null $name
 */
class T1876b_Recipe extends Doctrine_Record
{
    public function setTableDefinition()
    {
        $this->hasColumn('id', 'integer', null, array('autoincrement' => true, 'primary' => true));
        $this->hasColumn('company_id', 'integer', null);
        $this->hasColumn('name', 'string', 255);
    }

    public function setUp()
    {
        $this->hasOne('T1876b_Company as Company', array('local' => 'company_id', 'foreign' => 'id'));
        $this->hasMany('T1876b_RecipeIngredient as RecipeIngredients', array('local' => 'id', 'foreign' => 'recipe_id'));

        $this->actAs('SoftDelete');
    }
}

/**
 * @property string|null $name
 */
class T1876b_Company extends Doctrine_Record
{
    public function setTableDefinition()
    {
        $this->hasColumn('id', 'integer', null, array('autoincrement' => true, 'primary' => true));
        $this->hasColumn('name', 'string', 255);
    }

    public function setUp()
    {
        $this->hasMany('T1876b_Recipe as Recipes', array('local' => 'id', 'foreign' => 'company_id'));

        $this->actAs('SoftDelete');
    }
}

class T1876b_RecipeIngredient extends Doctrine_Record
{
    public function setTableDefinition()
    {
        $this->hasColumn('id', 'integer', null, array('autoincrement' => true, 'primary' => true));
        $this->hasColumn('recipe_id', 'integer', null);
        $this->hasColumn('name', 'string', 255);
    }

    public function setUp()
    {
        $this->hasOne('T1876b_Recipe as Recipe', array('local' => 'recipe_id', 'foreign' => 'id'));

        $this->actAs('SoftDelete');
    }
}
