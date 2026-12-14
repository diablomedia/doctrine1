<?php

/**
 * Doctrine_Ticket_638TestCase
 *
 * @package     Doctrine
 * @author      Tamcy <7am.online@gmail.com>
 * @license     http://www.opensource.org/licenses/lgpl-license.php LGPL
 * @category    Object Relational Mapping
 * @link        www.doctrine-project.org
 * @since       1.0
 * @version     $Revision$
 */

#[\PHPUnit\Framework\Attributes\Group('tickets')]
#[\PHPUnit\Framework\Attributes\Group('database')]
class Doctrine_Ticket_638TestCase extends Doctrine_UnitTestCase
{
    public function prepareData(): void
    {
    }

    public function prepareTables(): void
    {
        $this->tables = array('T638_Student', 'T638_Course', 'T638_StudentCourse');
        parent::prepareTables();
    }

    protected function newCourse(int|string $id, string $name): T638_Course
    {
        $course       = new T638_Course();
        $course->id   = $id;
        $course->name = $name;
        $course->save();
        return $course;
    }

    protected function newStudent(int|string $id, string $name): T638_Student
    {
        $u           = new T638_Student();
        $u->id       = $id;
        $u->name     = $name;
        $u->group_id = 1;
        $u->save();
        return $u;
    }

    protected function newStudentCourse(T638_Student $student, T638_Course $course): T638_StudentCourse
    {
        $sc             = new T638_StudentCourse;
        $sc->student_id = $student->id;
        $sc->course_id  = $course->id;
        $sc->save();
        return $sc;
    }

    public function testTicket(): void
    {
        $student1 = $this->newStudent('07090002', 'First Student');
        $course1  = $this->newCourse('MATH001', 'Maths');
        $course2  = $this->newCourse('ENG002', 'English Literature');

        $sc = new T638_StudentCourse;
        $sc->set('Student', $student1);
        $sc->set('Course', $course1);

        $this->assertSame('07090002', $student1->get('id'));
        $this->assertSame('MATH001', $course1->get('id'));
        $this->assertEquals('07090002', $sc->get('student_id'));
        $this->assertEquals('MATH001', $sc->get('course_id'));
        $this->assertSame($student1, $sc->get('Student'));
        $this->assertSame($course1, $sc->get('Course'));
    }
}


/**
 * @property int|string|null $id
 * @property int|string|null $group_id
 * @property string|null $name
 */
class T638_Student extends Doctrine_Record
{
    public function setTableDefinition()
    {
        $this->setTableName('T638_student');

        $this->hasColumn('s_id as id', 'varchar', 30, array(  'primary' => true,));
        $this->hasColumn('s_g_id as group_id', 'varchar', 30, array('notnull' => true));
        $this->hasColumn('s_name as name', 'varchar', 50, array('notnull' => true));
    }

    public function setUp()
    {
    }
}

/**
 * @property int|string|null $id
 * @property string|null $name
 */
class T638_Course extends Doctrine_Record
{
    public function setTableDefinition()
    {
        $this->setTableName('T638_course');

        $this->hasColumn('c_id as id', 'varchar', 20, array(  'primary' => true,));
        $this->hasColumn('c_name as name', 'varchar', 50, array('notnull' => true));
    }

    public function setUp()
    {
    }

    public function set($offset, $value, $load = true)
    {
        return parent::set($offset, $value, $load);
    }
}

/**
 * @property int|string|null $course_id
 * @property int|string|null $student_id
 */
class T638_StudentCourse extends Doctrine_Record
{
    public function setTableDefinition()
    {
        $this->setTableName('T638_Student_course');

        $this->hasColumn('sc_student_id as student_id', 'varchar', 30, array(  'primary' => true,));
        $this->hasColumn('sc_course_id as course_id', 'varchar', 20, array(  'primary' => true,));
        $this->hasColumn('sc_remark  as remark', 'varchar', 500, array('notnull' => true));
    }

    public function setUp()
    {
        $this->hasOne('T638_Student as Student', array('local' => 'sc_student_id', 'foreign' => 's_id'));
        $this->hasOne('T638_Course as Course', array('local' => 'sc_course_id', 'foreign' => 'c_id'));
    }
}
