<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

class AddSeminarioToCourseProgramType extends Migration
{
    public function up()
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE courses MODIFY programa ENUM('curso','diplomado','especializacion','seminario') NOT NULL");
        }
    }

    public function down()
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement("UPDATE courses SET programa = 'curso' WHERE programa = 'seminario'");
            DB::statement("ALTER TABLE courses MODIFY programa ENUM('curso','diplomado','especializacion') NOT NULL");
        }
    }
}