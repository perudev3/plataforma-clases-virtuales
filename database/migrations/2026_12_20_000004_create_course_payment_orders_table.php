<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateCoursePaymentOrdersTable extends Migration
{
    public function up()
    {
        Schema::create('course_payment_orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_id', 100)->unique();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('course_id');
            $table->unsignedInteger('amount');
            $table->string('currency', 3)->default('PEN');
            $table->string('status', 20)->default('pending');
            $table->string('transaction_uuid', 100)->nullable()->unique();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();

            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            $table->foreign('course_id')->references('id')->on('courses')->onDelete('cascade');
            $table->index(['user_id', 'course_id', 'status']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('course_payment_orders');
    }
}