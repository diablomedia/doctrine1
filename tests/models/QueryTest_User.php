<?php

/**
 * @property int|string|null $id
 * @property string|null $username
 * @property QueryTest_Rank $visibleRank
 */
class QueryTest_User extends Doctrine_Record
{
    public function setTableDefinition()
    {
        $this->hasColumn('id', 'integer', 4, ['primary', 'autoincrement', 'notnull']);
        $this->hasColumn(
            'username as username',
            'string',
            50,
            ['notnull'],
        );
        $this->hasColumn('visibleRankId', 'integer', 4);
        $this->hasColumn('subscriptionId', 'integer', 4);
    }

    /**
     * Runtime definition of the relationships to other entities.
     */
    public function setUp()
    {
        $this->hasOne('QueryTest_Rank as visibleRank', [
            'local' => 'visibleRankId', 'foreign' => 'id',
        ]);

        $this->hasOne('QueryTest_Subscription', [
            'local' => 'subscriptionId', 'foreign' => 'id',
        ]);

        $this->hasMany('QueryTest_Rank as ranks', [
            'local' => 'userId', 'foreign' => 'rankId', 'refClass' => 'QueryTest_UserRank',
        ]);
    }
}
