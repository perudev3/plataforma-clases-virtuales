<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddMissingAcademicFields extends Migration
{
    public function up()
    {
        if (!Schema::hasColumn('users', 'email_verified_at')) {
            Schema::table('users', function (Blueprint $table) {
                $table->timestamp('email_verified_at')->nullable();
            });
        }

        if (!Schema::hasColumn('users', 'dni')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('dni', 8)->nullable()->unique();
            });
        }

        Schema::table('courses', function (Blueprint $table) {
            if (!Schema::hasColumn('courses', 'price_display')) {
                $table->string('price_display')->default('regular');
            }
            if (!Schema::hasColumn('courses', 'is_featured')) {
                $table->boolean('is_featured')->default(false);
            }
            if (!Schema::hasColumn('courses', 'class_days')) {
                $table->string('class_days')->nullable();
            }
            if (!Schema::hasColumn('courses', 'start_time')) {
                $table->time('start_time')->nullable();
            }
            if (!Schema::hasColumn('courses', 'end_time')) {
                $table->time('end_time')->nullable();
            }
        });
    }

    public function down()
    {
        if (Schema::hasColumn('users', 'email_verified_at')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('email_verified_at');
            });
        }

        if (Schema::hasColumn('users', 'dni')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropUnique(['dni']);
                $table->dropColumn('dni');
            });
        }

        Schema::table('courses', function (Blueprint $table) {
            foreach (['price_display', 'is_featured', 'class_days', 'start_time', 'end_time'] as $column) {
                if (Schema::hasColumn('courses', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
}